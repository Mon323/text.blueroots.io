#!/bin/bash

# Nexus SMS - AWS Deployment Script
# This script builds and deploys the application to AWS ECS

set -e  # Exit on any error

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

# Configuration - UPDATE THESE VALUES
AWS_REGION="us-east-1"
AWS_ACCOUNT_ID="your-account-id"
ECR_REPOSITORY="nexus-sms"
ECS_CLUSTER="nexus-sms-cluster"
ECS_SERVICE="nexus-sms-service"

# Derived values
ECR_URI="${AWS_ACCOUNT_ID}.dkr.ecr.${AWS_REGION}.amazonaws.com/${ECR_REPOSITORY}"

echo -e "${BLUE}🚀 Nexus SMS AWS Deployment${NC}"
echo -e "${BLUE}============================${NC}"
echo ""

# Check prerequisites
echo -e "${YELLOW}📋 Checking prerequisites...${NC}"

if ! command -v docker &> /dev/null; then
    echo -e "${RED}❌ Docker is not installed${NC}"
    exit 1
fi

if ! command -v aws &> /dev/null; then
    echo -e "${RED}❌ AWS CLI is not installed${NC}"
    exit 1
fi

if ! aws sts get-caller-identity &> /dev/null; then
    echo -e "${RED}❌ AWS CLI not configured or no permissions${NC}"
    exit 1
fi

echo -e "${GREEN}✅ Prerequisites check passed${NC}"
echo ""

# Login to ECR
echo -e "${YELLOW}🔐 Logging into ECR...${NC}"
aws ecr get-login-password --region ${AWS_REGION} | docker login --username AWS --password-stdin ${ECR_URI}
echo -e "${GREEN}✅ ECR login successful${NC}"
echo ""

# Build Docker image
echo -e "${YELLOW}🏗️ Building Docker image...${NC}"
docker build -t ${ECR_REPOSITORY}:latest .
echo -e "${GREEN}✅ Docker image built successfully${NC}"
echo ""

# Tag image for ECR
echo -e "${YELLOW}🏷️ Tagging image for ECR...${NC}"
docker tag ${ECR_REPOSITORY}:latest ${ECR_URI}:latest
echo -e "${GREEN}✅ Image tagged for ECR${NC}"
echo ""

# Push to ECR
echo -e "${YELLOW}📤 Pushing image to ECR...${NC}"
docker push ${ECR_URI}:latest
echo -e "${GREEN}✅ Image pushed to ECR successfully${NC}"
echo ""

# Deploy to ECS
echo -e "${YELLOW}🚀 Deploying to ECS...${NC}"
aws ecs update-service \
    --cluster ${ECS_CLUSTER} \
    --service ${ECS_SERVICE} \
    --force-new-deployment \
    --region ${AWS_REGION}

echo -e "${GREEN}✅ ECS deployment initiated${NC}"
echo ""

# Wait for deployment to complete
echo -e "${YELLOW}⏳ Waiting for deployment to complete...${NC}"
aws ecs wait services-stable \
    --cluster ${ECS_CLUSTER} \
    --services ${ECS_SERVICE} \
    --region ${AWS_REGION}

echo -e "${GREEN}✅ Deployment completed successfully!${NC}"
echo ""

# Show service status
echo -e "${YELLOW}📊 Service Status:${NC}"
aws ecs describe-services \
    --cluster ${ECS_CLUSTER} \
    --services ${ECS_SERVICE} \
    --region ${AWS_REGION} \
    --query 'services[0].{Status:status,RunningCount:runningCount,DesiredCount:desiredCount,Events:events[0:3]}' \
    --output table

echo ""
echo -e "${GREEN}🎉 Deployment completed successfully!${NC}"
echo -e "${BLUE}Your Nexus SMS application is now running on AWS ECS.${NC}"
echo ""
echo -e "${YELLOW}📝 Next steps:${NC}"
echo "1. Check the application URL in your load balancer"
echo "2. Monitor logs: aws logs tail /ecs/nexus-sms-app --follow"
echo "3. Scale if needed: aws ecs update-service --cluster ${ECS_CLUSTER} --service ${ECS_SERVICE} --desired-count 2"
