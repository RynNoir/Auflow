import 'package:flutter/material.dart';

import '../../../core/config/app_config.dart';
import '../../../core/theme/app_colors.dart';
import 'auth_controller.dart';

class LoginPage extends StatefulWidget {
  const LoginPage({
    super.key,
    required this.controller,
  });

  final AuthController controller;

  @override
  State<LoginPage> createState() => _LoginPageState();
}

class _LoginPageState extends State<LoginPage> {
  final _formKey = GlobalKey<FormState>();
  final _emailController = TextEditingController();
  final _passwordController = TextEditingController();
  bool _obscurePassword = true;

  @override
  void dispose() {
    _emailController.dispose();
    _passwordController.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    widget.controller.clearErrors();
    final isValid = _formKey.currentState?.validate() ?? false;
    if (!isValid) {
      return;
    }

    FocusScope.of(context).unfocus();
    await widget.controller.login(
      email: _emailController.text,
      password: _passwordController.text,
    );
  }

  @override
  Widget build(BuildContext context) {
    return ListenableBuilder(
      listenable: widget.controller,
      builder: (context, _) {
        final controller = widget.controller;
        final isSubmitting = controller.isSubmitting;
        final errorMessage = controller.errorMessage;
        final sessionNotice = controller.sessionNotice;
        final emailServerError = controller.fieldErrors['email'];
        final passwordServerError = controller.fieldErrors['password'];

        return Scaffold(
          backgroundColor: AppColors.surface,
          body: SafeArea(
            child: Center(
              child: SingleChildScrollView(
                padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 24),
                child: ConstrainedBox(
                  constraints: const BoxConstraints(maxWidth: 420),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      _BrandHeader(),
                      const SizedBox(height: 24),
                      Container(
                        padding: const EdgeInsets.all(24),
                        decoration: BoxDecoration(
                          color: AppColors.white,
                          borderRadius: BorderRadius.circular(16),
                          border: Border.all(color: AppColors.line),
                          boxShadow: [
                            BoxShadow(
                              color: AppColors.ink.withValues(alpha: 0.04),
                              blurRadius: 16,
                              offset: const Offset(0, 4),
                            ),
                          ],
                        ),
                        child: Form(
                          key: _formKey,
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.stretch,
                            children: [
                              const Text(
                                'PORTAL STAF ANDROID',
                                style: TextStyle(
                                  fontSize: 11,
                                  fontWeight: FontWeight.w700,
                                  letterSpacing: 1.1,
                                  color: AppColors.primary,
                                ),
                              ),
                              const SizedBox(height: 6),
                              const Text(
                                'Masuk ke Auflow',
                                style: TextStyle(
                                  fontSize: 24,
                                  fontWeight: FontWeight.w700,
                                  color: AppColors.deep,
                                ),
                              ),
                              const SizedBox(height: 4),
                              const Text(
                                'Khusus akun Kasir dan Kurir cabang CV. Aufa yang masih aktif.',
                                style: TextStyle(
                                  fontSize: 13,
                                  color: AppColors.muted,
                                  height: 1.4,
                                ),
                              ),
                              if (AppConfig.peringatanAlamatServer != null) ...[
                                const SizedBox(height: 16),
                                _StatusBanner(
                                  key: const Key('login-server-warning'),
                                  message: AppConfig.peringatanAlamatServer!,
                                  backgroundColor: AppColors.warningSoft,
                                  foregroundColor: AppColors.warning,
                                  icon: Icons.warning_amber_outlined,
                                ),
                              ],
                              if (sessionNotice != null && errorMessage == null) ...[
                                const SizedBox(height: 16),
                                _StatusBanner(
                                  key: const Key('login-session-notice'),
                                  message: sessionNotice,
                                  backgroundColor: AppColors.infoSoft,
                                  foregroundColor: AppColors.info,
                                  icon: Icons.info_outline,
                                ),
                              ],
                              if (errorMessage != null) ...[
                                const SizedBox(height: 16),
                                _StatusBanner(
                                  key: const Key('login-error-banner'),
                                  message: errorMessage,
                                  backgroundColor: AppColors.dangerSoft,
                                  foregroundColor: AppColors.danger,
                                  icon: Icons.error_outline,
                                ),
                              ],
                              const SizedBox(height: 20),
                              const Text(
                                'Email Staf',
                                style: TextStyle(
                                  fontSize: 13,
                                  fontWeight: FontWeight.w600,
                                  color: AppColors.ink,
                                ),
                              ),
                              const SizedBox(height: 6),
                              TextFormField(
                                key: const Key('login-email-field'),
                                controller: _emailController,
                                enabled: !isSubmitting,
                                keyboardType: TextInputType.emailAddress,
                                textInputAction: TextInputAction.next,
                                autocorrect: false,
                                decoration: InputDecoration(
                                  hintText: 'kasir@auflow.test',
                                  prefixIcon: const Icon(
                                    Icons.mail_outline,
                                    color: AppColors.muted,
                                    size: 20,
                                  ),
                                  errorText: emailServerError,
                                ),
                                onChanged: (_) {
                                  if (controller.fieldErrors.isNotEmpty ||
                                      controller.errorMessage != null) {
                                    controller.clearErrors();
                                  }
                                },
                                validator: (value) {
                                  final trimmed = value?.trim() ?? '';
                                  if (trimmed.isEmpty) {
                                    return 'Email staf wajib diisi.';
                                  }
                                  if (!trimmed.contains('@') ||
                                      !trimmed.contains('.')) {
                                    return 'Format email tidak valid.';
                                  }
                                  return null;
                                },
                              ),
                              const SizedBox(height: 16),
                              const Text(
                                'Kata Sandi',
                                style: TextStyle(
                                  fontSize: 13,
                                  fontWeight: FontWeight.w600,
                                  color: AppColors.ink,
                                ),
                              ),
                              const SizedBox(height: 6),
                              TextFormField(
                                key: const Key('login-password-field'),
                                controller: _passwordController,
                                enabled: !isSubmitting,
                                obscureText: _obscurePassword,
                                textInputAction: TextInputAction.done,
                                onFieldSubmitted: (_) => _submit(),
                                decoration: InputDecoration(
                                  hintText: 'Masukkan kata sandi',
                                  prefixIcon: const Icon(
                                    Icons.lock_outline,
                                    color: AppColors.muted,
                                    size: 20,
                                  ),
                                  errorText: passwordServerError,
                                  suffixIcon: IconButton(
                                    key: const Key('toggle-password-visibility'),
                                    tooltip: _obscurePassword
                                        ? 'Tampilkan kata sandi'
                                        : 'Sembunyikan kata sandi',
                                    onPressed: isSubmitting
                                        ? null
                                        : () {
                                            setState(() {
                                              _obscurePassword =
                                                  !_obscurePassword;
                                            });
                                          },
                                    icon: Icon(
                                      _obscurePassword
                                          ? Icons.visibility_outlined
                                          : Icons.visibility_off_outlined,
                                      color: AppColors.muted,
                                      size: 20,
                                    ),
                                  ),
                                ),
                                onChanged: (_) {
                                  if (controller.fieldErrors.isNotEmpty ||
                                      controller.errorMessage != null) {
                                    controller.clearErrors();
                                  }
                                },
                                validator: (value) {
                                  if (value == null || value.isEmpty) {
                                    return 'Kata sandi wajib diisi.';
                                  }
                                  return null;
                                },
                              ),
                              const SizedBox(height: 24),
                              FilledButton(
                                key: const Key('login-submit-button'),
                                onPressed: isSubmitting ? null : _submit,
                                child: isSubmitting
                                    ? const Row(
                                        mainAxisAlignment:
                                            MainAxisAlignment.center,
                                        children: [
                                          SizedBox(
                                            width: 18,
                                            height: 18,
                                            child: CircularProgressIndicator(
                                              strokeWidth: 2.2,
                                              color: AppColors.white,
                                            ),
                                          ),
                                          SizedBox(width: 10),
                                          Text('Memproses…'),
                                        ],
                                      )
                                    : const Text('Masuk ke Aplikasi'),
                              ),
                            ],
                          ),
                        ),
                      ),
                      const SizedBox(height: 16),
                      const Text(
                        'Super Admin dan Admin Cabang mengelola depot melalui website Auflow.',
                        textAlign: TextAlign.center,
                        style: TextStyle(fontSize: 12, color: AppColors.muted),
                      ),
                    ],
                  ),
                ),
              ),
            ),
          ),
        );
      },
    );
  }
}

class _BrandHeader extends StatelessWidget {
  @override
  Widget build(BuildContext context) {
    return Row(
      mainAxisAlignment: MainAxisAlignment.center,
      children: [
        SizedBox(
          width: 44,
          height: 44,
          child: Image.asset(
            'assets/images/logo_auflow.png',
            fit: BoxFit.contain,
          ),
        ),
        const SizedBox(width: 12),
        const Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              'Auflow',
              style: TextStyle(
                fontSize: 22,
                fontWeight: FontWeight.w800,
                color: AppColors.deep,
                letterSpacing: -0.3,
              ),
            ),
            Text(
              'CV. Aufa Depot Air Minum',
              style: TextStyle(
                fontSize: 12,
                fontWeight: FontWeight.w500,
                color: AppColors.muted,
              ),
            ),
          ],
        ),
      ],
    );
  }
}

class _StatusBanner extends StatelessWidget {
  const _StatusBanner({
    super.key,
    required this.message,
    required this.backgroundColor,
    required this.foregroundColor,
    required this.icon,
  });

  final String message;
  final Color backgroundColor;
  final Color foregroundColor;
  final IconData icon;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: backgroundColor,
        borderRadius: BorderRadius.circular(10),
        border: Border.all(color: foregroundColor.withValues(alpha: 0.25)),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(icon, color: foregroundColor, size: 18),
          const SizedBox(width: 10),
          Expanded(
            child: Text(
              message,
              style: TextStyle(
                fontSize: 13,
                fontWeight: FontWeight.w500,
                color: foregroundColor,
                height: 1.35,
              ),
            ),
          ),
        ],
      ),
    );
  }
}
