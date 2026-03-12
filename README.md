# Kwezi Learn Platform

A comprehensive subscription-based learning management system built on Moodle with modern SaaS-style UI, proctored examinations, live video conferencing, and automated payment processing.

![Version](https://img.shields.io/badge/version-1.0.0-blue.svg)
![Moodle](https://img.shields.io/badge/moodle-3.11+-orange.svg)
![PHP](https://img.shields.io/badge/php-8.0+-purple.svg)
![License](https://img.shields.io/badge/license-GPL--3.0-green.svg)

---

## 🌟 Features

### For Students

- **📚 Subscription-Based Access**: Monthly subscriptions by category/subject
- **🎥 Live Classes**: Real-time video conferencing with teachers
- **📝 Proctored Quizzes**: AI-powered exam monitoring with webcam & screen tracking
- **📊 Progress Tracking**: Detailed analytics and performance reports
- **💳 Flexible Payments**: Stripe and PayPal integration
- **📱 Mobile Responsive**: Modern, clean UI that works on all devices

### For Teachers

- **✅ Easy Application**: Simple teacher registration and approval process
- **💰 Automated Earnings**: Hourly rate + per-student bonuses
- **📅 Session Management**: Schedule and conduct live classes
- **👥 Student Analytics**: Track attendance and engagement
- **⭐ Rating System**: Build reputation through student feedback
- **💸 Transparent Payouts**: Clear earnings dashboard with payout tracking

### For Administrators

- **📈 Revenue Dashboard**: Real-time financial analytics
- **👨‍🏫 Teacher Management**: Review applications, assign categories, manage payouts
- **📊 Comprehensive Reports**: Subscriptions, revenue, engagement metrics
- **🔧 Flexible Configuration**: Subscription plans, pricing, categories
- **🔒 Security**: Role-based access control, audit logging
- **⚡ Performance**: Redis caching, optimized queries

---

## 🏗️ Architecture

### Technology Stack

- **Platform**: Moodle 3.11+ (PHP 8.0+)
- **Database**: MySQL 8.0+ / MariaDB 10.5+
- **Cache**: Redis 6.0+
- **Web Server**: Nginx
- **Video Conferencing**: Jitsi Meet (self-hosted or cloud)
- **Payment Processing**: Stripe, PayPal

### Custom Components

#### Core Plugins

- `local/kwezi_core` - Core functionality and database schema
- `enrol/kwezi_subscription` - Subscription-based enrollment
- `payment/kwezi` - Payment gateway integration
- `mod/kwezi_proctorquiz` - Proctored quiz system
- `local/kwezi_live` - Live video conferencing
- `local/kwezi_teacher` - Teacher application and management

#### UI Components

- `theme/kwezi_modern` - Modern SaaS-style theme
- `blocks/kwezi_student_dashboard` - Student dashboard widget
- `blocks/kwezi_teacher_dashboard` - Teacher dashboard widget
- `blocks/kwezi_admin_dashboard` - Admin analytics dashboard

---

## 📦 Installation

### Quick Start

```bash
# Clone repository
git clone https://github.com/yourusername/kwezi-learn.git

# Copy to Moodle directory
cd kwezi-learn
cp -r * /var/www/moodle/

# Set permissions
sudo chown -R www-data:www-data /var/www/moodle

# Visit your Moodle site and run the installation wizard
```

For detailed installation instructions, see [INSTALLATION.md](INSTALLATION.md).

### Prerequisites

- Ubuntu 20.04+ or similar Linux distribution
- PHP 8.0+ with required extensions
- MySQL 8.0+ or MariaDB 10.5+
- Redis 6.0+
- Nginx or Apache
- SSL certificate (recommended)

---

## 📖 Usage Guide

### For Students

#### 1. Subscribe to a Category

1. Browse available course categories
2. Select a subscription plan
3. Complete payment via Stripe or PayPal
4. Instant access to all courses in that category

#### 2. Join Live Classes

1. View upcoming sessions on your dashboard
2. Click "Join Now" when the session is live
3. Automatic attendance tracking
4. Access recorded sessions later

#### 3. Take Proctored Quizzes

1. Grant webcam and microphone permissions
2. Enter fullscreen mode
3. Complete quiz while being monitored
4. Review proctoring report after submission

### For Teachers

#### 1. Apply to Teach

1. Register as a user
2. Complete teacher application form
3. Upload credentials and resume
4. Wait for admin approval

#### 2. Conduct Live Classes

1. Schedule sessions in assigned courses
2. Start session at scheduled time
3. Automatic room creation via Jitsi
4. Session duration tracked for earnings

#### 3. Track Earnings

1. View dashboard for earnings summary
2. Earnings calculated automatically:
   - Base: Hourly rate × duration
   - Bonus: Per-student attendance bonus
3. Request payout when ready

### For Administrators

#### 1. Manage Teachers

1. Review pending applications
2. Approve/reject with feedback
3. Assign teachers to categories
4. Set hourly rates and limits

#### 2. Configure Subscriptions

1. Create course categories
2. Define subscription plans per category
3. Set pricing and duration
4. Manage active subscriptions

#### 3. Process Payouts

1. Review pending teacher earnings
2. Export to CSV for accounting
3. Mark as paid after processing
4. Optional: Integrate with Stripe Connect

---

## 🔒 Security Features

### Proctoring System

- **Webcam Monitoring**: Real-time face detection
- **Tab Switching Detection**: Alerts on window changes
- **Screen Recording**: Optional recording of quiz attempts
- **Violation Logging**: Timestamped event tracking
- **Risk Scoring**: AI-based suspicious activity detection

### Data Protection

- **HTTPS Enforcement**: SSL/TLS encryption
- **Secure Payments**: PCI-compliant tokenized transactions
- **Role-Based Access**: Granular permission control
- **Audit Logging**: Complete activity tracking
- **GDPR Compliance**: Data retention and deletion policies

---

## 🎨 Customization

### Theme Customization

The Kwezi Modern theme uses CSS variables for easy customization:

```css
:root {
  --primary-color: #4f46e5; /* Indigo */
  --accent-color: #06b6d4; /* Cyan */
  --background: #f8fafc; /* Light gray */
}
```

### Payment Gateway Configuration

Add your payment provider credentials in Site Administration:

```php
// Stripe
$config->stripe_publishable_key = 'pk_live_...';
$config->stripe_secret_key = 'sk_live_...';

// PayPal
$config->paypal_client_id = '...';
$config->paypal_secret = '...';
```

### Jitsi Configuration

For self-hosted Jitsi:

```php
$config->jitsi_domain = 'meet.yourdomain.com';
$config->jitsi_app_id = 'your_app_id';
$config->jitsi_app_secret = 'your_app_secret';
```

---

## 🔄 Automated Tasks

The following tasks run automatically via cron:

| Task                    | Frequency     | Description                                     |
| ----------------------- | ------------- | ----------------------------------------------- |
| Expire Subscriptions    | Every 6 hours | Mark expired subscriptions as inactive          |
| Sync Enrollments        | Every 4 hours | Update course access based on subscriptions     |
| Calculate Earnings      | Daily @ 2 AM  | Process teacher earnings for completed sessions |
| Cleanup Old Sessions    | Daily @ 3 AM  | Cancel unstarted sessions older than 24h        |
| Cleanup Proctoring Data | Monthly       | Delete proctoring records older than 90 days    |
| Update Teacher Ratings  | Daily @ 1 AM  | Recalculate teacher performance ratings         |
| Send Renewal Reminders  | Daily @ 9 AM  | Email users with expiring subscriptions         |

---

## 📊 Database Schema

### Key Tables

- `kwezi_teacher_applications` - Teacher application submissions
- `kwezi_teacher_profiles` - Active teacher profiles
- `kwezi_subscription_plans` - Available subscription plans
- `kwezi_student_subscriptions` - Active student subscriptions
- `kwezi_class_sessions` - Live class sessions
- `kwezi_teacher_earnings` - Teacher earnings records
- `kwezi_payments` - Payment transactions
- `kwezi_proctor_attempts` - Proctored quiz monitoring
- `kwezi_proctor_violations` - Proctoring violation logs

See [db/schema.sql](db/schema.sql) for complete schema.

---

## 🚀 Performance Optimization

### Caching Strategy

- **Application Cache**: Redis for session and application cache
- **Database Cache**: Query result caching
- **Static Assets**: CDN integration for media files
- **OPcache**: PHP bytecode caching

### Scalability

- **Horizontal Scaling**: Load balancer + multiple app servers
- **Database Replication**: Master-slave MySQL setup
- **CDN**: CloudFlare or AWS CloudFront
- **Object Storage**: S3 for file storage

---

## 🤝 Contributing

We welcome contributions! Please see our contributing guidelines:

1. Fork the repository
2. Create a feature branch (`git checkout -b feature/amazing-feature`)
3. Commit your changes (`git commit -m 'Add amazing feature'`)
4. Push to the branch (`git push origin feature/amazing-feature`)
5. Open a Pull Request

---

## 📄 License

This project is licensed under the GNU General Public License v3.0 - see the [LICENSE](LICENSE) file for details.

---

## 📞 Support

- **Documentation**: [INSTALLATION.md](INSTALLATION.md)
- **Issues**: [GitHub Issues](https://github.com/yourusername/kwezi-learn/issues)
- **Email**: support@kwezilearn.com

---

## 🙏 Acknowledgments

- Built on [Moodle](https://moodle.org/) - The world's open source learning platform
- Video conferencing powered by [Jitsi](https://jitsi.org/)
- Payment processing via [Stripe](https://stripe.com/) and [PayPal](https://paypal.com/)

---

## 🗺️ Roadmap

### Version 1.1 (Q2 2026)

- [ ] AI auto-grading system
- [ ] AI tutor assistant chatbot
- [ ] Multi-language support
- [ ] Multi-currency support

### Version 2.0 (Q4 2026)

- [ ] Mobile apps (iOS, Android) using Flutter
- [ ] Advanced analytics with ML insights
- [ ] Gamification features
- [ ] Virtual classroom whiteboard

---

**Made with ❤️ by the Kwezi Learn Team**
