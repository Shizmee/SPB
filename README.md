# SPB Mobile App

A React Native mobile application for the Speedboat Management System (SPB). This app provides mobile access to vehicle management, fuel tracking, trip recording, and reporting features.

## Features

- **Authentication System**: Secure login with role-based access control
- **Dashboard**: Overview of fleet status, recent activity, and quick actions
- **Vehicle Management**: View and manage speedboats, buggies, and dhonis
- **Fuel Tracking**: Record fuel readings and monitor consumption
- **Trip Management**: Log trips with passenger counts and trip details
- **Reports**: Generate and view various reports
- **Offline Support**: Work without internet connection with data sync
- **Real-time Updates**: Live data synchronization

## Prerequisites

Before you begin, ensure you have the following installed:

- **Node.js** (v16 or higher)
- **npm** or **yarn**
- **React Native CLI**
- **Android Studio** (for Android development)
- **Xcode** (for iOS development, macOS only)
- **Java Development Kit (JDK)** 11 or higher

## Installation

1. **Clone the repository**
   ```bash
   git clone <repository-url>
   cd SPB-Mobile-App
   ```

2. **Install dependencies**
   ```bash
   npm install
   # or
   yarn install
   ```

3. **Install iOS dependencies** (macOS only)
   ```bash
   cd ios && pod install && cd ..
   ```

4. **Environment Setup**
   - Copy `env.example` to `.env`
   - Update the API configuration in `.env`:
     ```
     API_BASE_URL=http://your-server-ip/SPB
     ```

## Running the App

### Android

1. **Start Metro bundler**
   ```bash
   npm start
   # or
   yarn start
   ```

2. **Run on Android device/emulator**
   ```bash
   npm run android
   # or
   yarn android
   ```

### iOS (macOS only)

1. **Start Metro bundler**
   ```bash
   npm start
   # or
   yarn start
   ```

2. **Run on iOS simulator/device**
   ```bash
   npm run ios
   # or
   yarn ios
   ```

## Project Structure

```
src/
├── components/          # Reusable UI components
├── screens/            # Screen components
├── services/           # API services and data management
├── navigation/         # Navigation configuration
├── store/             # State management (Context, Redux)
├── utils/             # Utility functions and constants
└── assets/            # Images, fonts, and other assets
```

## Key Components

### Authentication
- **AuthContext**: Manages user authentication state
- **LoginScreen**: User login interface
- **authService**: Handles API authentication calls

### Navigation
- **AppNavigator**: Main navigation structure
- **TabNavigator**: Bottom tab navigation
- **DrawerNavigator**: Side drawer navigation

### Services
- **dashboardService**: Dashboard data management
- **vehicleService**: Vehicle-related API calls
- **fuelService**: Fuel tracking functionality
- **tripService**: Trip management

## API Integration

The app connects to your existing SPB PHP backend. You'll need to create API endpoints for:

- Authentication (`/api/login.php`, `/api/logout.php`)
- Dashboard data (`/api/dashboard.php`)
- Vehicle management (`/api/vehicles/`)
- Fuel readings (`/api/fuel/`)
- Trip management (`/api/trips/`)
- Reports (`/api/reports/`)

## Development

### Adding New Screens

1. Create a new screen component in `src/screens/`
2. Add navigation route in `src/navigation/AppNavigator.js`
3. Update navigation types if using TypeScript

### Adding New Services

1. Create a new service file in `src/services/`
2. Use the existing `api` instance from `authService.js`
3. Follow the established error handling patterns

### Styling

The app uses:
- **React Native Paper**: Material Design components
- **Custom theme**: Defined in `src/utils/theme.js`
- **StyleSheet**: For component-specific styles

## Building for Production

### Android

1. **Generate signed APK**
   ```bash
   cd android
   ./gradlew assembleRelease
   ```

2. **Generate signed AAB** (for Google Play Store)
   ```bash
   cd android
   ./gradlew bundleRelease
   ```

### iOS

1. **Archive for App Store**
   - Open `ios/SPBMobileApp.xcworkspace` in Xcode
   - Select "Any iOS Device" as target
   - Product → Archive
   - Follow App Store Connect upload process

## Troubleshooting

### Common Issues

1. **Metro bundler issues**
   ```bash
   npm start -- --reset-cache
   ```

2. **Android build issues**
   ```bash
   cd android && ./gradlew clean && cd ..
   ```

3. **iOS build issues**
   ```bash
   cd ios && pod deintegrate && pod install && cd ..
   ```

### Debugging

- Use React Native Debugger for better debugging experience
- Enable remote debugging on device/emulator
- Check Metro bundler logs for detailed error information

## Contributing

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Test thoroughly
5. Submit a pull request

## License

This project is licensed under the MIT License - see the LICENSE file for details.

## Support

For support and questions:
- Check the troubleshooting section
- Review the existing codebase
- Contact the development team

## Version History

- **v1.0.0**: Initial release with core functionality
- Basic authentication and dashboard
- Vehicle management features
- Fuel tracking system
- Trip recording capabilities
