# Timed Quiz Contest - WordPress Plugin

A comprehensive WordPress plugin for creating engaging timed quiz contests with user registration, scoring, winner selection, and advanced features like spin-the-wheel tie-breakers and single question mode.

## 🚀 Quick Start

### Automatic Setup (Recommended)
1. **Install and Activate** the plugin
2. **Dummy data is automatically inserted** on first activation
3. **Use the shortcode** `[timed_quiz]` on any page/post
4. **Test the complete functionality** with sample data

### Manual Setup
1. Go to **Quiz Contest > Manage Quizzes** in WordPress admin
2. Click **"Insert Sample Data"** button to add demo content
3. Or create your own quiz manually

## 📋 Core Features

### ✅ User Registration System
- **Required Fields**: Full Name, Email, Phone Number, College/Company Name, City
- **Secure Storage**: Data stored in custom database table with proper sanitization
- **Rate Limiting**: Prevents spam registrations
- **Security Logging**: Tracks suspicious activities
- **Quiz-Specific Registration**: Users register for each quiz separately

### ✅ Quiz Management System
- **Admin Backend**: Create quizzes with multiple questions
- **Question Types**: 4 options per question with correct answer and weight
- **Time Limits**: 5, 10, or 15 minutes per quiz
- **Prize Management**: Define what winners receive
- **Logo Support**: Add custom quiz logo
- **Sponsor Integration**: Display sponsor logos below quiz

### ✅ Advanced Quiz Features
- **Single Question Mode**: Display one question at a time with navigation
- **Skip Functionality**: Allow users to skip questions with configurable penalties
- **Random Question Order**: Fisher-Yates shuffle algorithm for true randomization
- **Auto Submit on Timeout**: Automatic quiz submission when timer expires
- **Real-time Timer**: Countdown with visual feedback and auto-submit

### ✅ Frontend Functionality
- **Shortcode**: `[timed_quiz]` for easy embedding
- **Auto-Registration**: Seamless user registration flow
- **Countdown Timer**: Real-time countdown with auto-submit
- **Responsive Design**: Works on all devices
- **Secure Submission**: AJAX-based with nonce protection
- **Progress Tracking**: Visual progress indicators

### ✅ Score Calculation & Results
- **Weighted Scoring**: Points based on question weights
- **Real-time Calculation**: "Calculating Score..." animation
- **Admin Results Panel**: View all participants and scores
- **Winner Selection**: Automatic winner detection
- **Tie Resolution**: "Spin the Wheel" randomizer for ties
- **Detailed Reports**: Question-by-question analysis with time tracking

### ✅ Enhanced Features
- **Real-time Scoreboard**: Live updates with 5-second intervals
- **Full-screen Quiz Interface**: Immersive experience for admin monitoring
- **Prize Distribution System**: Custom prize categories (Top 1, 2, 10, 20)
- **Print Functionality**: Print-friendly detailed reports
- **Wheel Animation**: Enhanced visual effects with confetti and sound

## 🎯 Sample Data Included

The plugin comes with comprehensive sample data for immediate testing:

### Sample Quiz: "General Knowledge Challenge 2024"
- **10 Questions** covering various topics
- **Time Limit**: 10 minutes
- **Prize Description**: $500 Amazon Gift Card + Certificate
- **Sample Logo**: Placeholder logo URL
- **4 Sponsor Logos**: Placeholder sponsor images

### Sample Questions
1. What is the capital of France? (Paris)
2. Which planet is known as the Red Planet? (Mars)
3. What year did World War II end? (1945)
4. Who wrote "Romeo and Juliet"? (William Shakespeare)
5. What is the largest ocean on Earth? (Pacific Ocean)
6. Which element has the chemical symbol "O"? (Oxygen)
7. What is the main component of the sun? (Hydrogen gas)
8. How many sides does a hexagon have? (6)
9. Which country is home to the kangaroo? (Australia)
10. What is the largest mammal in the world? (Blue Whale)

### Sample Users & Results
- **5 Sample Users** with different scores
- **Realistic Score Distribution**: 78-95 points
- **Tie Scenario**: Two users with 95 points (tests spin wheel)
- **Varied Completion Times**: 8-10 minutes

## 📖 Usage Instructions

### For Administrators

#### 1. Managing Quizzes
- Go to **Quiz Contest > Manage Quizzes**
- Create new quizzes with title, description, time limit
- Add prize descriptions and sponsor logos
- Configure advanced features (single question mode, skip functionality, etc.)
- Manage existing quizzes and questions

#### 2. Adding Questions
- Navigate to **Quiz Contest > Manage Questions**
- Add questions with 4 options each
- Set correct answers and point weights
- Reorder questions as needed

#### 3. Viewing Results
- Go to **Quiz Contest > Results**
- View all participants and their scores
- Use "Announce Results" to highlight winners
- Spin the wheel for tie resolution
- View detailed reports with question-by-question analysis

#### 4. Settings
- Access **Quiz Contest > Settings**
- Configure time limits, retake policies
- Set rate limiting and security options
- Configure prize distribution
- Reset data if needed

### For End Users

#### 1. Taking the Quiz
1. Visit a page with `[timed_quiz]` shortcode
2. Register with your details
3. Start the quiz when ready
4. Answer questions within the time limit
5. View your score and results

#### 2. Quiz Experience
- **Registration**: Quick form with validation
- **Timer**: Countdown with auto-submit
- **Questions**: Multiple choice with clear options
- **Single Question Mode**: One question at a time with navigation
- **Skip Option**: Skip questions with penalty points
- **Results**: Immediate score calculation
- **Prizes**: See what you could win

## 🔧 Installation

### Method 1: WordPress Admin
1. Go to **Plugins > Add New**
2. Upload the plugin ZIP file
3. Click **Activate**
4. Sample data will be automatically inserted

### Method 2: Manual Installation
1. Extract plugin files to `/wp-content/plugins/timed-quiz-contest/`
2. Activate via WordPress admin
3. Sample data will be automatically inserted

## 🎨 Customization

### Styling
- CSS files in `/assets/css/`
- Frontend styles in `frontend.css`
- Admin styles in `admin.css`
- Responsive design included

### Shortcode Options
```php
[timed_quiz] // Basic usage
[timed_quiz quiz_id="1"] // Specific quiz
[timed_quiz show_timer="true"] // Show timer
```

### Hooks and Filters
- `tqc_before_quiz` - Before quiz starts
- `tqc_after_quiz` - After quiz completion
- `tqc_quiz_results` - Modify results display
- `tqc_user_registration` - Customize registration

## 🔒 Security Features

### Data Protection
- **Input Sanitization**: All user inputs sanitized using WordPress functions
- **SQL Prepared Statements**: Prevents SQL injection
- **Nonce Verification**: CSRF protection
- **Capability Checks**: Admin-only actions
- **Rate Limiting**: Prevents abuse
- **Security Logging**: Tracks suspicious activities

### Enhanced Security
- **Security Headers**: X-Frame-Options, X-Content-Type-Options, X-XSS-Protection
- **Content Security Policy**: Comprehensive CSP headers
- **Brute Force Protection**: IP blocking after failed attempts
- **File Upload Security**: Strict validation and restrictions
- **Session Security**: Secure session handling
- **IP Blacklisting**: Automatic blocking of suspicious IPs

### Privacy Compliance
- **GDPR Ready**: Data minimization and user rights
- **Cookie Management**: Secure session handling
- **Data Retention**: Configurable retention policies
- **Export/Delete**: User data management

## 🗄️ Database Structure

### Tables Created
- `wp_tqc_users` - User registration data
- `wp_tqc_quizzes` - Quiz information
- `wp_tqc_questions` - Quiz questions and options
- `wp_tqc_results` - User quiz results
- `wp_tqc_detailed_answers` - Individual question responses
- `wp_tqc_wheel_spins` - Spin wheel history

### Sample Data Verification
Check if sample data exists:
```sql
SELECT COUNT(*) FROM wp_tqc_quizzes;
SELECT COUNT(*) FROM wp_tqc_questions;
SELECT COUNT(*) FROM wp_tqc_users;
SELECT COUNT(*) FROM wp_tqc_results;
```

## 🚀 Performance

### Optimization Tips
- **Caching**: Use WordPress caching plugins
- **Database**: Regular cleanup of old data
- **Images**: Optimize logo and sponsor images
- **CDN**: Use CDN for static assets

### Resource Usage
- **Memory**: Minimal memory footprint
- **Database**: Efficient queries with indexes
- **Frontend**: Optimized JavaScript and CSS
- **AJAX**: Lightweight AJAX requests

## 🎯 Advanced Features

### Single Question Mode
- **Progress Bar**: Visual progress indicator
- **Slide Navigation**: Smooth transitions between questions
- **Skip Functionality**: Configurable penalty points for skipped questions
- **Time Tracking**: Records time spent on each question
- **Detailed Reports**: Question-by-question analysis

### Spin the Wheel Tie-Breaker
- **Interactive Animation**: Smooth wheel spinning with physics
- **Visual Effects**: Glow, sparkle, confetti, and sound effects
- **Winner Calculation**: Accurate winner selection based on wheel position
- **Persistent Storage**: Spin history saved in database
- **Admin Control**: Ability to respin if needed

### Real-time Features
- **Live Scoreboard**: Real-time updates every 5 seconds
- **Full-screen Interface**: Immersive admin monitoring
- **Auto-submit**: Automatic quiz submission on timeout
- **Progress Tracking**: Real-time progress indicators

### Prize Distribution
- **Custom Categories**: Top 1, 2, 10, 20 winners
- **Flexible Structure**: JSON-based prize configuration
- **Admin Interface**: Easy prize management
- **Frontend Display**: Prize information shown to users

## 🐛 Troubleshooting

### Common Issues

#### Quiz Not Displaying
- Check if shortcode is properly placed: `[timed_quiz]`
- Verify quiz is active in admin
- Check browser console for JavaScript errors

#### Registration Issues
- Ensure all required fields are filled
- Check email format validity
- Verify rate limiting settings

#### Timer Problems
- Clear browser cache
- Check JavaScript is enabled
- Verify time limit settings

#### Spin Wheel Issues
- Check console for JavaScript errors
- Verify tie scenario exists
- Ensure wheel container is created properly

### Debug Mode
Enable WordPress debug mode to see detailed error messages:
```php
// In wp-config.php
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
```

## 📈 Future Enhancements

### Planned Features
- **Email Notifications**: Winner announcements
- **Social Sharing**: Share results on social media
- **Analytics Dashboard**: Detailed participation stats
- **Multi-language Support**: Internationalization
- **API Integration**: External service connections
- **Advanced Scoring**: Time-based bonus points

### Custom Development
- **Custom Themes**: Branded quiz themes
- **Advanced Questions**: Image-based questions
- **Team Contests**: Group participation
- **Leaderboards**: Real-time rankings

## 🤝 Support

### Documentation
- **User Guide**: This README file
- **Security Documentation**: Comprehensive security measures
- **Code Comments**: Inline documentation
- **Testing Guides**: Step-by-step testing procedures

### Getting Help
1. Check this README for solutions
2. Review WordPress error logs
3. Test with sample data first
4. Contact plugin support

## 📄 License

This plugin is licensed under the GPL v2 or later.

## 🙏 Credits

- **WordPress**: Built on WordPress platform
- **Bootstrap**: Responsive design framework
- **Placeholder.com**: Sample images
- **Community**: WordPress developer community

## 🏆 Production Ready

This plugin has been thoroughly tested and is production-ready with:

- ✅ **Enterprise-grade security** with comprehensive protection
- ✅ **Optimized performance** for high-traffic environments
- ✅ **Complete functionality** with all features working
- ✅ **WordPress.org compliance** ready for submission
- ✅ **Comprehensive documentation** for users and developers
- ✅ **Zero critical vulnerabilities** after security audit

---

**Ready to create engaging quiz contests? Install the plugin and start with the included sample data!** 🎉
