# Nexus SMS - AWS Development Environment

This guide covers deploying Nexus SMS to AWS for development and demonstration purposes.

## 🏗️ Architecture Overview

### **AWS Services Used:**
- **ECS (Elastic Container Service)** - Container orchestration
- **ECR (Elastic Container Registry)** - Docker image storage
- **RDS MySQL** - Database
- **ElastiCache Redis** - Cache and queues
- **S3** - File storage
- **Application Load Balancer** - Traffic distribution
- **VPC** - Network isolation

### **Container Structure:**
- **App Container** - Laravel application (PHP 8.2)
- **Nginx Container** - Web server and reverse proxy

## 🚀 Quick Start

### **Prerequisites:**
- AWS CLI configured
- Docker installed
- Terraform (for infrastructure)

### **1. Deploy Infrastructure (Terraform):**
```bash
# Navigate to your Terraform directory
cd terraform/

# Initialize and plan
terraform init
terraform plan

# Deploy infrastructure
terraform apply
```

### **2. Build and Push Docker Image:**
```bash
# Login to ECR
aws ecr get-login-password --region us-east-1 | docker login --username AWS --password-stdin your-account.dkr.ecr.us-east-1.amazonaws.com

# Build image
docker build -t nexus-sms .

# Tag for ECR
docker tag nexus-sms:latest your-account.dkr.ecr.us-east-1.amazonaws.com/nexus-sms:latest

# Push to ECR
docker push your-account.dkr.ecr.us-east-1.amazonaws.com/nexus-sms:latest
```

### **3. Deploy to ECS:**
```bash
# Update ECS service (forces new deployment)
aws ecs update-service --cluster nexus-sms-cluster --service nexus-sms-service --force-new-deployment

# Check deployment status
aws ecs describe-services --cluster nexus-sms-cluster --services nexus-sms-service
```

## 🔧 Configuration

### **Environment Variables:**
Copy `docker.env.dev` to `.env` and update with your AWS service endpoints:

```bash
# Database
DB_HOST=your-rds-endpoint.region.rds.amazonaws.com
DB_USERNAME=nexus_user
DB_PASSWORD=your_secure_password

# Redis
REDIS_HOST=your-elasticache-endpoint.region.cache.amazonaws.com

# S3
AWS_BUCKET=your-nexus-sms-bucket
AWS_ACCESS_KEY_ID=your_access_key
AWS_SECRET_ACCESS_KEY=your_secret_key
```

### **ECS Task Definition:**
The task definition runs both containers:
- **nexus-sms-app** (port 9000) - Laravel application
- **nginx** (port 80) - Web server

## 📊 Monitoring and Management

### **View ECS Status:**
```bash
# List clusters
aws ecs list-clusters

# List services
aws ecs list-services --cluster nexus-sms-cluster

# View service details
aws ecs describe-services --cluster nexus-sms-cluster --services nexus-sms-service

# View running tasks
aws ecs list-tasks --cluster nexus-sms-cluster --service-name nexus-sms-service
```

### **View Logs:**
```bash
# Get task ARN
TASK_ARN=$(aws ecs list-tasks --cluster nexus-sms-cluster --service-name nexus-sms-service --query 'taskArns[0]' --output text)

# View app logs
aws logs tail /ecs/nexus-sms-app --follow

# View nginx logs
aws logs tail /ecs/nexus-sms-nginx --follow
```

### **Scale Service:**
```bash
# Scale to 2 instances
aws ecs update-service --cluster nexus-sms-cluster --service nexus-sms-service --desired-count 2

# Scale to 1 instance
aws ecs update-service --cluster nexus-sms-cluster --service nexus-sms-service --desired-count 1
```

## 🔄 Deployment Pipeline

### **Automated Deployment Script:**
```bash
#!/bin/bash
# deploy-aws.sh

echo "Building Docker image..."
docker build -t nexus-sms .

echo "Tagging for ECR..."
docker tag nexus-sms:latest your-account.dkr.ecr.us-east-1.amazonaws.com/nexus-sms:latest

echo "Pushing to ECR..."
docker push your-account.dkr.ecr.us-east-1.amazonaws.com/nexus-sms:latest

echo "Deploying to ECS..."
aws ecs update-service --cluster nexus-sms-cluster --service nexus-sms-service --force-new-deployment

echo "Deployment complete!"
```

### **Make it executable:**
```bash
chmod +x deploy-aws.sh
```

## 🚨 Troubleshooting

### **Common Issues:**

#### **Container Won't Start:**
```bash
# Check task definition
aws ecs describe-task-definition --task-definition nexus-sms-task

# Check service events
aws ecs describe-services --cluster nexus-sms-cluster --services nexus-sms-service --query 'services[0].events'
```

#### **Database Connection Issues:**
- Verify RDS security group allows ECS access
- Check database endpoint in environment variables
- Ensure database is publicly accessible (for dev)

#### **Redis Connection Issues:**
- Verify ElastiCache security group allows ECS access
- Check Redis endpoint in environment variables
- Ensure Redis cluster is running

#### **S3 Access Issues:**
- Verify IAM roles have S3 permissions
- Check bucket name and region
- Ensure bucket exists and is accessible

### **Debug Commands:**
```bash
# SSH into ECS instance (if using EC2 launch type)
aws ec2 describe-instances --filters "Name=tag:Name,Values=nexus-sms-ecs-instance"

# Check container logs
aws logs describe-log-groups --log-group-name-prefix /ecs/nexus-sms
```

## 💰 Cost Optimization

### **Development Environment Costs (Monthly):**
- **ECS Fargate**: ~$30-50 (2 containers, minimal usage)
- **RDS MySQL**: ~$50-100 (db.t3.micro)
- **ElastiCache Redis**: ~$30-50 (cache.t3.micro)
- **S3**: ~$5-10 (minimal storage)
- **ALB**: ~$20-30
- **Data Transfer**: ~$10-20
- **Total**: ~$145-260/month

### **Cost Reduction Tips:**
- Use smaller instance types for development
- Schedule shutdown during off-hours
- Monitor and optimize resource usage
- Use Spot instances where possible

## 🔐 Security Considerations

### **Development Environment:**
- RDS and ElastiCache in private subnets
- ECS tasks in private subnets
- ALB in public subnets
- Security groups restrict access

### **Production Hardening:**
- Enable encryption at rest
- Use IAM roles instead of access keys
- Implement proper backup strategies
- Add monitoring and alerting

## 📚 Next Steps

### **For Production:**
1. **Security Hardening** - Fix demo mode, debug settings
2. **Monitoring** - Add CloudWatch dashboards
3. **Backup Strategy** - Automated RDS backups
4. **Load Testing** - Verify performance under load
5. **SSL/TLS** - Proper certificates and HTTPS

### **For Scaling:**
1. **Auto Scaling** - Scale based on CPU/memory
2. **CDN** - CloudFront for static assets
3. **Database Read Replicas** - For read-heavy workloads
4. **Redis Cluster** - For high availability

---

**Need Help?** Check the logs, verify configuration, and ensure all AWS services are running properly.
