import 'package:flutter/material.dart';

import 'core/theme/app_colors.dart';
import 'core/theme/app_theme.dart';
import 'features/auth/presentation/auth_controller.dart';
import 'features/auth/presentation/login_page.dart';
import 'features/home/presentation/staff_home_shell.dart';

class AuflowApp extends StatefulWidget {
  const AuflowApp({
    super.key,
    required this.authController,
    this.autoRestoreSession = true,
  });

  final AuthController authController;
  final bool autoRestoreSession;

  @override
  State<AuflowApp> createState() => _AuflowAppState();
}

class _AuflowAppState extends State<AuflowApp> {
  @override
  void initState() {
    super.initState();
    if (widget.autoRestoreSession) {
      WidgetsBinding.instance.addPostFrameCallback((_) {
        widget.authController.restoreSession();
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'Auflow',
      debugShowCheckedModeBanner: false,
      theme: AppTheme.light(),
      themeMode: ThemeMode.light,
      home: ListenableBuilder(
        listenable: widget.authController,
        builder: (context, _) {
          final controller = widget.authController;
          final user = controller.user;

          if (controller.status == AuthStatus.initializing) {
            return const _SessionCheckingScreen();
          }

          if (controller.status == AuthStatus.authenticated && user != null) {
            return StaffHomeShell(
              user: user,
              authController: controller,
            );
          }

          return LoginPage(controller: controller);
        },
      ),
    );
  }
}

class _SessionCheckingScreen extends StatelessWidget {
  const _SessionCheckingScreen();

  @override
  Widget build(BuildContext context) {
    return const Scaffold(
      key: Key('session-checking-screen'),
      backgroundColor: AppColors.surface,
      body: Center(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            CircularProgressIndicator(color: AppColors.primary),
            SizedBox(height: 16),
            Text(
              'Memeriksa sesi staf Auflow…',
              style: TextStyle(
                fontSize: 14,
                fontWeight: FontWeight.w600,
                color: AppColors.deep,
              ),
            ),
          ],
        ),
      ),
    );
  }
}
