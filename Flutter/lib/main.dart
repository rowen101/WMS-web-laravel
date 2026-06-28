import 'package:app/screens/domain_screen.dart';
import 'package:app/screens/home_screen.dart';
import 'package:app/screens/password_screen.dart';
import 'package:app/screens/username_screen.dart';
import 'package:flutter/material.dart';
import 'package:app/screens/auth_screen.dart';
import 'package:app/providers/auth_provider.dart';
import 'package:app/providers/theme_provider.dart';
import 'package:app/providers/movement_provider.dart';
import 'package:provider/provider.dart';

void main() async {
  WidgetsFlutterBinding.ensureInitialized();
  runApp(
    MultiProvider(
      providers: [
        ChangeNotifierProvider(create: (context) => AuthProvider()),
        ChangeNotifierProvider(create: (context) => ThemeProvider()),
        ChangeNotifierProvider(create: (context) => MovementProvider()),
      ],
      child: const MyApp(),
    ),
  );
}

class MyApp extends StatelessWidget {
  const MyApp({super.key});

  @override
  Widget build(BuildContext context) {
    return Consumer<ThemeProvider>(
      builder: (context, themeProvider, _) {
        return MaterialApp(
          title: 'My App',
          debugShowCheckedModeBanner: false,
          themeMode: themeProvider.themeMode,
          theme: ThemeData(
            colorScheme: ColorScheme.fromSeed(
              seedColor: const Color.fromARGB(255, 15, 148, 20),
              brightness: Brightness.light,
            ),
            appBarTheme: const AppBarTheme(
              backgroundColor: Color.fromARGB(255, 15, 148, 20),
              foregroundColor: Colors.white,
            ),
            useMaterial3: true,
          ),
          darkTheme: ThemeData(
            colorScheme: ColorScheme.fromSeed(
              seedColor: const Color(0xFF1E232B),
              brightness: Brightness.dark,
            ),
            appBarTheme: const AppBarTheme(
              backgroundColor: Color(0xFF1E232B),
              foregroundColor: Colors.white,
            ),
            scaffoldBackgroundColor: const Color(0xFF14181F),
            cardColor: const Color(0xFF1E232B),
            useMaterial3: true,
          ),
          home: const AuthScreen(),
          routes: {
            '/auth': (context) => const AuthScreen(),
            '/domain': (context) => const DomainScreen(),
            '/username': (context) => const UsernameScreen(domain: ''),
            '/password': (context) => const PasswordScreen(),
            '/home': (context) => const HomeScreen(),
          },
        );
      },
    );
  }
}
