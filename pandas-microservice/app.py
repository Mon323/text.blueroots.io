"""
Pandas Microservice for Smart CSV Import
FastAPI service with fuzzy column matching and data normalization
"""

from fastapi import FastAPI, UploadFile, File, HTTPException
from fastapi.responses import JSONResponse
from pydantic import BaseModel
from typing import List, Dict, Optional, Any
import pandas as pd
import numpy as np
from io import StringIO, BytesIO
from difflib import SequenceMatcher
import re
import logging

# Configure logging
logging.basicConfig(level=logging.INFO)
logger = logging.getLogger(__name__)

app = FastAPI(
    title="Nexus SMS - Pandas Microservice",
    description="Smart CSV processing with fuzzy column matching",
    version="1.0.0"
)


class ColumnMapping(BaseModel):
    """Column mapping result"""
    detected_column: str
    mapped_to: str
    confidence: float
    sample_values: List[str]


class AnalysisResult(BaseModel):
    """CSV analysis result"""
    total_rows: int
    total_columns: int
    columns: List[str]
    column_mappings: List[ColumnMapping]
    phone_column: Optional[str]
    name_columns: List[str]
    email_column: Optional[str]
    sample_data: List[Dict[str, Any]]


class NormalizedData(BaseModel):
    """Normalized contact data"""
    phone_number: str
    first_name: Optional[str] = None
    last_name: Optional[str] = None
    email: Optional[str] = None
    custom_fields: Dict[str, Any] = {}


# Known column patterns for fuzzy matching
COLUMN_PATTERNS = {
    'phone': [
        'phone', 'mobile', 'cell', 'telephone', 'tel', 'ph', 'contact',
        'number', 'phone_number', 'mobile_number', 'cell_phone',
        'phone no', 'mobile no', 'contact number'
    ],
    'first_name': [
        'first', 'first_name', 'firstname', 'fname', 'given_name',
        'first name', 'given name', 'forename'
    ],
    'last_name': [
        'last', 'last_name', 'lastname', 'lname', 'surname',
        'last name', 'family_name', 'family name'
    ],
    'full_name': [
        'name', 'full_name', 'fullname', 'full name', 'contact_name',
        'contact name', 'customer_name', 'customer name'
    ],
    'email': [
        'email', 'e-mail', 'email_address', 'email address',
        'mail', 'e_mail', 'contact_email'
    ]
}


def fuzzy_match_column(column_name: str, patterns: List[str]) -> float:
    """
    Calculate fuzzy match confidence between column name and patterns
    Returns confidence score 0.0 to 1.0
    """
    column_clean = column_name.lower().strip().replace('_', ' ').replace('-', ' ')

    best_match = 0.0
    for pattern in patterns:
        # Exact match
        if column_clean == pattern:
            return 1.0

        # Contains match
        if pattern in column_clean or column_clean in pattern:
            best_match = max(best_match, 0.8)

        # Fuzzy string similarity
        similarity = SequenceMatcher(None, column_clean, pattern).ratio()
        best_match = max(best_match, similarity)

    return best_match


def detect_phone_number(value: str) -> bool:
    """Check if value looks like a phone number"""
    if pd.isna(value) or not isinstance(value, str):
        return False

    # Remove common separators
    cleaned = re.sub(r'[\s\-\(\)\.]', '', str(value))

    # Check if it's mostly digits and appropriate length
    if re.match(r'^[\+]?[0-9]{10,15}$', cleaned):
        return True

    return False


def detect_email(value: str) -> bool:
    """Check if value looks like an email"""
    if pd.isna(value) or not isinstance(value, str):
        return False

    email_pattern = r'^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$'
    return bool(re.match(email_pattern, str(value).strip()))


def analyze_column_content(series: pd.Series) -> Dict[str, Any]:
    """Analyze column content to help with mapping"""
    sample_values = series.dropna().head(5).astype(str).tolist()

    # Check content type
    phone_count = sum(detect_phone_number(val) for val in series.dropna().head(20))
    email_count = sum(detect_email(val) for val in series.dropna().head(20))

    return {
        'sample_values': sample_values,
        'has_phones': phone_count > 10,  # More than 50% are phone numbers
        'has_emails': email_count > 10,  # More than 50% are emails
        'non_null_count': series.notna().sum(),
        'unique_count': series.nunique()
    }


@app.get("/")
async def root():
    """Health check endpoint"""
    return {
        "service": "Pandas Microservice",
        "status": "healthy",
        "version": "1.0.0"
    }


@app.post("/analyze", response_model=AnalysisResult)
async def analyze_csv(file: UploadFile = File(...)):
    """
    Analyze CSV file and detect column mappings
    """
    try:
        # Read CSV file
        contents = await file.read()

        # Try different encodings
        encodings = ['utf-8', 'latin-1', 'iso-8859-1', 'cp1252']
        df = None

        for encoding in encodings:
            try:
                df = pd.read_csv(BytesIO(contents), encoding=encoding)
                logger.info(f"Successfully read CSV with encoding: {encoding}")
                break
            except UnicodeDecodeError:
                continue

        if df is None:
            raise HTTPException(status_code=400, detail="Unable to decode CSV file")

        # Analyze columns
        column_mappings = []
        phone_column = None
        name_columns = []
        email_column = None

        for column in df.columns:
            content_analysis = analyze_column_content(df[column])

            # Try to map this column
            best_match = None
            best_confidence = 0.0

            for field_type, patterns in COLUMN_PATTERNS.items():
                confidence = fuzzy_match_column(column, patterns)

                # Boost confidence based on content analysis
                if field_type == 'phone' and content_analysis['has_phones']:
                    confidence = min(1.0, confidence + 0.3)
                if field_type == 'email' and content_analysis['has_emails']:
                    confidence = min(1.0, confidence + 0.3)

                if confidence > best_confidence:
                    best_confidence = confidence
                    best_match = field_type

            # Only include mappings with >0.3 confidence
            if best_match and best_confidence > 0.3:
                mapping = ColumnMapping(
                    detected_column=column,
                    mapped_to=best_match,
                    confidence=round(best_confidence, 2),
                    sample_values=content_analysis['sample_values']
                )
                column_mappings.append(mapping)

                # Track special columns
                if best_match == 'phone' and best_confidence > 0.5:
                    phone_column = column
                if best_match in ['first_name', 'last_name', 'full_name']:
                    name_columns.append(column)
                if best_match == 'email' and best_confidence > 0.5:
                    email_column = column

        # Get sample data
        sample_data = df.head(5).replace({np.nan: None}).to_dict('records')

        result = AnalysisResult(
            total_rows=len(df),
            total_columns=len(df.columns),
            columns=df.columns.tolist(),
            column_mappings=column_mappings,
            phone_column=phone_column,
            name_columns=name_columns,
            email_column=email_column,
            sample_data=sample_data
        )

        logger.info(f"Analyzed CSV: {len(df)} rows, {len(df.columns)} columns")
        return result

    except Exception as e:
        logger.error(f"Error analyzing CSV: {str(e)}")
        raise HTTPException(status_code=500, detail=str(e))


@app.post("/normalize")
async def normalize_csv(
    file: UploadFile = File(...),
    phone_column: str = None,
    first_name_column: str = None,
    last_name_column: str = None,
    full_name_column: str = None,
    email_column: str = None
):
    """
    Normalize CSV data into standard contact format
    """
    try:
        # Read CSV file
        contents = await file.read()

        # Try different encodings
        encodings = ['utf-8', 'latin-1', 'iso-8859-1', 'cp1252']
        df = None

        for encoding in encodings:
            try:
                df = pd.read_csv(BytesIO(contents), encoding=encoding)
                break
            except UnicodeDecodeError:
                continue

        if df is None:
            raise HTTPException(status_code=400, detail="Unable to decode CSV file")

        # Validate phone column exists
        if not phone_column or phone_column not in df.columns:
            raise HTTPException(
                status_code=400,
                detail=f"Phone column '{phone_column}' not found in CSV"
            )

        normalized_contacts = []
        skipped_rows = 0

        for idx, row in df.iterrows():
            # Extract phone number
            phone = str(row[phone_column]).strip() if pd.notna(row[phone_column]) else None

            # Skip if no phone number
            if not phone or phone == 'nan':
                skipped_rows += 1
                continue

            # Normalize phone number (remove non-digits except +)
            phone_normalized = re.sub(r'[^\d\+]', '', phone)

            # Skip if phone is too short
            if len(re.sub(r'[\+]', '', phone_normalized)) < 10:
                skipped_rows += 1
                continue

            # Extract names
            first_name = None
            last_name = None

            if full_name_column and full_name_column in df.columns:
                full_name = str(row[full_name_column]).strip() if pd.notna(row[full_name_column]) else None
                if full_name and full_name != 'nan':
                    # Split full name
                    name_parts = full_name.split()
                    if len(name_parts) >= 2:
                        first_name = name_parts[0]
                        last_name = ' '.join(name_parts[1:])
                    elif len(name_parts) == 1:
                        first_name = name_parts[0]

            # Override with explicit first/last name columns if provided
            if first_name_column and first_name_column in df.columns:
                fn = str(row[first_name_column]).strip() if pd.notna(row[first_name_column]) else None
                if fn and fn != 'nan':
                    first_name = fn

            if last_name_column and last_name_column in df.columns:
                ln = str(row[last_name_column]).strip() if pd.notna(row[last_name_column]) else None
                if ln and ln != 'nan':
                    last_name = ln

            # Extract email
            email = None
            if email_column and email_column in df.columns:
                em = str(row[email_column]).strip() if pd.notna(row[email_column]) else None
                if em and em != 'nan' and detect_email(em):
                    email = em

            # Collect custom fields (other columns)
            custom_fields = {}
            for col in df.columns:
                if col not in [phone_column, first_name_column, last_name_column, full_name_column, email_column]:
                    value = row[col]
                    if pd.notna(value) and str(value).strip() != 'nan':
                        custom_fields[col] = str(value).strip()

            normalized_contacts.append({
                'phone_number': phone_normalized,
                'first_name': first_name,
                'last_name': last_name,
                'email': email,
                'custom_fields': custom_fields
            })

        logger.info(f"Normalized {len(normalized_contacts)} contacts, skipped {skipped_rows} rows")

        return {
            'success': True,
            'total_processed': len(df),
            'contacts_normalized': len(normalized_contacts),
            'skipped_rows': skipped_rows,
            'contacts': normalized_contacts
        }

    except Exception as e:
        logger.error(f"Error normalizing CSV: {str(e)}")
        raise HTTPException(status_code=500, detail=str(e))


@app.get("/health")
async def health():
    """Health check for container orchestration"""
    return {"status": "healthy", "service": "pandas-microservice"}


if __name__ == "__main__":
    import uvicorn
    uvicorn.run(app, host="0.0.0.0", port=8001)
