# GPS Tracking System

## Overview
The GPS tracking system allows staff members to share their location with administrators for real-time monitoring and coordination. The system is designed with privacy and security in mind, ensuring only authorized personnel can access location data.

## Features

### For Staff Users
- **Personal GPS Tracking**: Users can enable/disable location tracking on their devices
- **Location History**: View their own location history and track movement patterns
- **Real-time Updates**: Location updates every 1 minute when tracking is active
- **Privacy Control**: Users have full control over when their location is shared

### For Administrators
- **Live Location Map**: Real-time map showing all active users' locations
- **User Status Monitoring**: See which users are currently online/offline
- **Location History**: Access to historical location data for all users
- **Statistics Dashboard**: Overview of tracking activity and user engagement

## Technical Implementation

### Database Schema
```sql
CREATE TABLE user_locations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    username VARCHAR(50) NOT NULL,
    latitude DECIMAL(10, 8) NOT NULL,
    longitude DECIMAL(11, 8) NOT NULL,
    accuracy DECIMAL(10, 2),
    timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_timestamp (user_id, timestamp),
    INDEX idx_timestamp (timestamp)
);
```

### Permission System
- **gps_tracking**: Allows users to enable personal GPS tracking
- **gps_admin**: Allows administrators to view all users' locations

### API Endpoints
- `update_location.php`: Receives location updates from user devices
- `get_locations.php`: Provides location data for admin dashboard

## User Guide

### For Staff Members

1. **Accessing GPS Tracking**
   - Log into the web app
   - Navigate to "GPS Tracking" in the sidebar
   - Click on "My Location"

2. **Starting Location Tracking**
   - Click the "Start Tracking" button
   - Allow location access when prompted by the browser
   - Your location will be updated every minute automatically

3. **Stopping Location Tracking**
   - Click the "Stop Tracking" button
   - Location updates will cease immediately

4. **Viewing Location History**
   - Your recent location history is displayed on the right panel
   - Click on any location to center the map on that point

### For Administrators

1. **Accessing Admin Map**
   - Log into the web app as a manager
   - Navigate to "GPS Tracking" in the sidebar
   - Click on "Admin Map"

2. **Viewing User Locations**
   - All active users are displayed as markers on the map
   - Click on any marker to see user details
   - Green markers indicate recently active users (within 5 minutes)
   - Red markers indicate inactive users

3. **Real-time Updates**
   - The map automatically refreshes every 30 seconds
   - Use the "Refresh" button for manual updates
   - Statistics are updated in real-time

## Security Features

### Privacy Protection
- Users must explicitly enable tracking
- Location data is tied to user accounts
- Users can stop tracking at any time
- Only administrators can view all users' locations

### Data Security
- All location data is stored securely in the database
- API endpoints require authentication
- Location updates are validated for accuracy
- HTTPS encryption for all data transmission

### Access Control
- Role-based permissions prevent unauthorized access
- Only managers can view the admin map
- Users can only see their own location history
- Session-based authentication required

## Browser Compatibility

### Supported Browsers
- Chrome 50+
- Firefox 55+
- Safari 10+
- Edge 79+

### Requirements
- HTTPS connection (required for geolocation API)
- User permission for location access
- JavaScript enabled
- Modern browser with geolocation support

## Mobile Usage

### Best Practices
- Use the web app in mobile browsers for optimal GPS accuracy
- Keep the browser tab active for continuous tracking
- Ensure location services are enabled on the device
- Use high-accuracy mode for better location precision

### Battery Optimization
- Location updates occur every 1 minute to balance accuracy and battery life
- Users can manually stop tracking to save battery
- Background location updates are not supported

## Troubleshooting

### Common Issues

1. **Location Permission Denied**
   - Check browser settings for location permissions
   - Ensure the site is accessed via HTTPS
   - Try refreshing the page and allowing location access

2. **Inaccurate Location**
   - Move to an area with better GPS signal
   - Wait a few minutes for GPS to stabilize
   - Check if high-accuracy mode is enabled

3. **Tracking Not Working**
   - Verify internet connection
   - Check if JavaScript is enabled
   - Ensure the browser supports geolocation API

4. **Admin Map Not Loading**
   - Verify you have admin permissions
   - Check if any users have active tracking
   - Refresh the page and try again

### Error Messages
- "Geolocation is not supported": Update to a modern browser
- "Permission denied": Allow location access in browser settings
- "Timeout": Check internet connection and GPS signal
- "Access denied": Verify user permissions and authentication

## Configuration

### Update Intervals
- Location updates: 60 seconds (configurable in JavaScript)
- Admin map refresh: 30 seconds (configurable in JavaScript)
- Online status threshold: 5 minutes (configurable in PHP)

### Accuracy Settings
- High accuracy mode enabled by default
- Maximum age: 60 seconds
- Timeout: 10 seconds

## Maintenance

### Database Cleanup
Consider implementing a cleanup script to remove old location data:
```sql
-- Remove location data older than 30 days
DELETE FROM user_locations 
WHERE timestamp < DATE_SUB(NOW(), INTERVAL 30 DAY);
```

### Performance Optimization
- Monitor database size and performance
- Consider archiving old location data
- Optimize indexes for query performance

## Future Enhancements

### Potential Features
- Geofencing capabilities
- Route tracking and analysis
- Location-based alerts
- Integration with external mapping services
- Mobile app development
- Offline location caching

### Technical Improvements
- WebSocket implementation for real-time updates
- Push notifications for location events
- Advanced analytics and reporting
- API rate limiting and optimization
