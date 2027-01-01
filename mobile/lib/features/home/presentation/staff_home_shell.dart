import 'package:flutter/material.dart';

import '../../../core/theme/app_colors.dart';
import '../../auth/domain/staff_role.dart';
import '../../auth/domain/staff_user.dart';
import '../../auth/presentation/auth_controller.dart';
import '../../cod_manual/data/cod_manual_repository.dart';
import '../../cod_manual/presentation/cod_manual_controller.dart';
import '../../cod_manual/presentation/cod_manual_page.dart';
import '../../kasir_canvassing/data/kasir_canvassing_repository.dart';
import '../../kasir_canvassing/presentation/kasir_canvassing_controller.dart';
import '../../kasir_canvassing/presentation/kasir_canvassing_page.dart';
import '../../kasir_pesanan/data/kasir_pesanan_repository.dart';
import '../../kasir_pesanan/presentation/kasir_pesanan_controller.dart';
import '../../kasir_pesanan/presentation/kasir_pesanan_page.dart';
import '../../kurir_canvassing/data/kurir_canvassing_repository.dart';
import '../../kurir_canvassing/presentation/kurir_canvassing_controller.dart';
import '../../kurir_canvassing/presentation/kurir_canvassing_page.dart';
import '../../kurir_qris/presentation/kurir_qris_page.dart';
import '../../kurir_tugas/data/kurir_tugas_repository.dart';
import '../../kurir_tugas/presentation/kurir_tugas_controller.dart';
import '../../kurir_tugas/presentation/kurir_tugas_page.dart';
import '../../walkin/data/walkin_repository.dart';
import '../../walkin/presentation/walkin_controller.dart';
import '../../walkin/presentation/walkin_page.dart';

class StaffHomeShell extends StatefulWidget {
  const StaffHomeShell({
    super.key,
    required this.user,
    required this.authController,
    this.walkInController,
    this.codManualController,
    this.kasirCanvassingController,
    this.kasirPesananController,
    this.kurirTugasController,
    this.kurirCanvassingController,
  });

  final StaffUser user;
  final AuthController authController;
  final WalkInController? walkInController;
  final CodManualController? codManualController;
  final KasirCanvassingController? kasirCanvassingController;
  final KasirPesananController? kasirPesananController;
  final KurirTugasController? kurirTugasController;
  final KurirCanvassingController? kurirCanvassingController;

  @override
  State<StaffHomeShell> createState() => _StaffHomeShellState();
}

class _StaffHomeShellState extends State<StaffHomeShell> {
  int _selectedIndex = 0;
  WalkInController? _ownedWalkInController;
  CodManualController? _ownedCodManualController;
  KasirCanvassingController? _ownedKasirCanvassingController;
  KasirPesananController? _ownedKasirPesananController;
  KurirTugasController? _ownedKurirTugasController;
  KurirCanvassingController? _ownedKurirCanvassingController;

  WalkInController? get _walkInController =>
      widget.walkInController ?? _ownedWalkInController;

  CodManualController? get _codManualController =>
      widget.codManualController ?? _ownedCodManualController;

  KasirCanvassingController? get _kasirCanvassingController =>
      widget.kasirCanvassingController ?? _ownedKasirCanvassingController;

  KasirPesananController? get _kasirPesananController =>
      widget.kasirPesananController ?? _ownedKasirPesananController;

  KurirTugasController? get _kurirTugasController =>
      widget.kurirTugasController ?? _ownedKurirTugasController;

  KurirCanvassingController? get _kurirCanvassingController =>
      widget.kurirCanvassingController ?? _ownedKurirCanvassingController;

  @override
  void initState() {
    super.initState();
    _syncRoleControllers();
  }

  @override
  void didUpdateWidget(covariant StaffHomeShell oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.user.role != widget.user.role) {
      _selectedIndex = 0;
    }
    if (oldWidget.walkInController != widget.walkInController ||
        oldWidget.codManualController != widget.codManualController ||
        oldWidget.kasirCanvassingController !=
            widget.kasirCanvassingController ||
        oldWidget.kasirPesananController != widget.kasirPesananController ||
        oldWidget.kurirTugasController != widget.kurirTugasController ||
        oldWidget.kurirCanvassingController != widget.kurirCanvassingController ||
        oldWidget.user.role != widget.user.role ||
        oldWidget.user.id != widget.user.id) {
      _syncRoleControllers();
    }
  }

  void _syncRoleControllers() {
    if (widget.user.role == StaffRole.kasir && widget.walkInController == null) {
      _ownedWalkInController ??= WalkInController(
        repository: WalkInRepository(
          apiClient: widget.authController.repository.apiClient,
          tokenStorage: widget.authController.repository.tokenStorage,
        ),
        onSessionExpired: widget.authController.handleSessionExpired,
      );
    } else if (widget.user.role != StaffRole.kasir ||
        widget.walkInController != null) {
      _ownedWalkInController?.dispose();
      _ownedWalkInController = null;
    }

    if (widget.user.role == StaffRole.kasir &&
        widget.codManualController == null) {
      _ownedCodManualController ??= CodManualController(
        repository: CodManualRepository(
          apiClient: widget.authController.repository.apiClient,
          tokenStorage: widget.authController.repository.tokenStorage,
        ),
        onSessionExpired: widget.authController.handleSessionExpired,
      );
    } else if (widget.user.role != StaffRole.kasir ||
        widget.codManualController != null) {
      _ownedCodManualController?.dispose();
      _ownedCodManualController = null;
    }

    if (widget.user.role == StaffRole.kasir &&
        widget.kasirCanvassingController == null) {
      _ownedKasirCanvassingController ??= KasirCanvassingController(
        repository: KasirCanvassingRepository(
          apiClient: widget.authController.repository.apiClient,
          tokenStorage: widget.authController.repository.tokenStorage,
        ),
        onSessionExpired: widget.authController.handleSessionExpired,
      );
    } else if (widget.user.role != StaffRole.kasir ||
        widget.kasirCanvassingController != null) {
      _ownedKasirCanvassingController?.dispose();
      _ownedKasirCanvassingController = null;
    }

    if (widget.user.role == StaffRole.kasir &&
        widget.kasirPesananController == null) {
      _ownedKasirPesananController ??= KasirPesananController(
        repository: KasirPesananRepository(
          apiClient: widget.authController.repository.apiClient,
          tokenStorage: widget.authController.repository.tokenStorage,
        ),
        onSessionExpired: widget.authController.handleSessionExpired,
      );
    } else if (widget.user.role != StaffRole.kasir ||
        widget.kasirPesananController != null) {
      _ownedKasirPesananController?.dispose();
      _ownedKasirPesananController = null;
    }

    if (widget.user.role == StaffRole.kurir &&
        widget.kurirTugasController == null) {
      _ownedKurirTugasController ??= KurirTugasController(
        repository: KurirTugasRepository(
          apiClient: widget.authController.repository.apiClient,
          tokenStorage: widget.authController.repository.tokenStorage,
        ),
        onSessionExpired: widget.authController.handleSessionExpired,
      );
    } else if (widget.user.role != StaffRole.kurir ||
        widget.kurirTugasController != null) {
      _ownedKurirTugasController?.dispose();
      _ownedKurirTugasController = null;
    }

    if (widget.user.role == StaffRole.kurir &&
        widget.kurirCanvassingController == null) {
      _ownedKurirCanvassingController ??= KurirCanvassingController(
        repository: KurirCanvassingRepository(
          apiClient: widget.authController.repository.apiClient,
          tokenStorage: widget.authController.repository.tokenStorage,
        ),
        onSessionExpired: widget.authController.handleSessionExpired,
      );
    } else if (widget.user.role != StaffRole.kurir ||
        widget.kurirCanvassingController != null) {
      _ownedKurirCanvassingController?.dispose();
      _ownedKurirCanvassingController = null;
    }
  }

  @override
  void dispose() {
    _ownedWalkInController?.dispose();
    _ownedCodManualController?.dispose();
    _ownedKasirCanvassingController?.dispose();
    _ownedKasirPesananController?.dispose();
    _ownedKurirTugasController?.dispose();
    _ownedKurirCanvassingController?.dispose();
    super.dispose();
  }

  List<_RoleDestination> _destinationsFor(StaffRole role) {
    return switch (role) {
      StaffRole.kasir => [
          _RoleDestination(
            label: 'Walk-in',
            icon: Icons.point_of_sale_outlined,
            selectedIcon: Icons.point_of_sale,
            page: WalkInPage(
              key: const Key('kasir-tab-walkin'),
              controller: _walkInController!,
            ),
          ),
          _RoleDestination(
            label: 'Telp/WA',
            icon: Icons.local_shipping_outlined,
            selectedIcon: Icons.local_shipping,
            page: CodManualPage(
              key: const Key('kasir-tab-cod'),
              controller: _codManualController!,
            ),
          ),
          _RoleDestination(
            label: 'Canvassing',
            icon: Icons.verified_outlined,
            selectedIcon: Icons.verified,
            page: KasirCanvassingPage(
              key: const Key('kasir-tab-canvassing'),
              controller: _kasirCanvassingController!,
            ),
          ),
          _RoleDestination(
            label: 'Pesanan COD',
            icon: Icons.assignment_outlined,
            selectedIcon: Icons.assignment,
            page: KasirPesananPage(
              key: const Key('kasir-tab-pesanan'),
              controller: _kasirPesananController!,
            ),
          ),
        ],
      StaffRole.kurir => [
          _RoleDestination(
            label: 'Tugas Antar',
            icon: Icons.delivery_dining_outlined,
            selectedIcon: Icons.delivery_dining,
            page: KurirTugasPage(
              key: const Key('kurir-tab-tugas'),
              controller: _kurirTugasController!,
            ),
          ),
          _RoleDestination(
            label: 'QRIS',
            icon: Icons.qr_code_2_outlined,
            selectedIcon: Icons.qr_code_2,
            page: KurirQrisPage(
              key: const Key('kurir-tab-qris'),
              namaCabang: widget.user.namaCabang,
              ambilQr: KurirTugasRepository(
                apiClient: widget.authController.repository.apiClient,
                tokenStorage: widget.authController.repository.tokenStorage,
              ).fetchQrBytes,
              onSessionExpired: widget.authController.handleSessionExpired,
            ),
          ),
          _RoleDestination(
            label: 'Canvassing',
            icon: Icons.inventory_2_outlined,
            selectedIcon: Icons.inventory_2,
            page: KurirCanvassingPage(
              key: const Key('kurir-tab-canvassing'),
              controller: _kurirCanvassingController!,
            ),
          ),
        ],
    };
  }

  Future<void> _confirmLogout() async {
    final shouldLogout = await showDialog<bool>(
      context: context,
      builder: (dialogContext) {
        return AlertDialog(
          backgroundColor: AppColors.white,
          title: const Text(
            'Keluar dari Aplikasi?',
            style: TextStyle(color: AppColors.deep, fontWeight: FontWeight.w700),
          ),
          content: const Text(
            'Sesi token di perangkat ini akan dicabut dan Anda harus masuk kembali untuk bekerja.',
            style: TextStyle(color: AppColors.muted),
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.of(dialogContext).pop(false),
              child: const Text('Batal'),
            ),
            FilledButton(
              key: const Key('confirm-logout-button'),
              style: FilledButton.styleFrom(
                minimumSize: const Size(96, 40),
                backgroundColor: AppColors.danger,
              ),
              onPressed: () => Navigator.of(dialogContext).pop(true),
              child: const Text('Keluar'),
            ),
          ],
        );
      },
    );

    if (shouldLogout == true) {
      await widget.authController.logout();
    }
  }

  @override
  Widget build(BuildContext context) {
    final destinations = _destinationsFor(widget.user.role);
    final safeIndex = _selectedIndex.clamp(0, destinations.length - 1);

    return ListenableBuilder(
      listenable: widget.authController,
      builder: (context, _) {
        final isLoggingOut = widget.authController.isLoggingOut;

        return Scaffold(
          backgroundColor: AppColors.surface,
          appBar: AppBar(
            titleSpacing: 16,
            title: Row(
              children: [
                SizedBox(
                  width: 34,
                  height: 34,
                  child: Image.asset(
                    'assets/images/logo_auflow.png',
                    fit: BoxFit.contain,
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const Text(
                        'Auflow',
                        style: TextStyle(
                          fontSize: 16,
                          fontWeight: FontWeight.w800,
                          color: AppColors.deep,
                        ),
                      ),
                      Text(
                        widget.user.namaCabang,
                        key: const Key('home-branch-name'),
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(
                          fontSize: 11,
                          fontWeight: FontWeight.w500,
                          color: AppColors.muted,
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
            actions: [
              IconButton(
                key: const Key('logout-button'),
                tooltip: 'Keluar',
                onPressed: isLoggingOut ? null : _confirmLogout,
                icon: isLoggingOut
                    ? const SizedBox(
                        width: 18,
                        height: 18,
                        child: CircularProgressIndicator(strokeWidth: 2),
                      )
                    : const Icon(
                        Icons.logout_rounded,
                        color: AppColors.danger,
                      ),
              ),
              const SizedBox(width: 4),
            ],
            bottom: const PreferredSize(
              preferredSize: Size.fromHeight(1),
              child: Divider(height: 1, color: AppColors.line),
            ),
          ),
          body: Column(
            children: [
              _StaffIdentityBar(user: widget.user),
              Expanded(child: destinations[safeIndex].page),
            ],
          ),
          bottomNavigationBar: NavigationBar(
            key: Key('nav-${widget.user.role.apiValue}'),
            selectedIndex: safeIndex,
            onDestinationSelected: (index) {
              setState(() {
                _selectedIndex = index;
              });
            },
            destinations: [
              for (final item in destinations)
                NavigationDestination(
                  icon: Icon(item.icon),
                  selectedIcon: Icon(item.selectedIcon),
                  label: item.label,
                ),
            ],
          ),
        );
      },
    );
  }
}

class _StaffIdentityBar extends StatelessWidget {
  const _StaffIdentityBar({required this.user});

  final StaffUser user;

  @override
  Widget build(BuildContext context) {
    final isKasir = user.role == StaffRole.kasir;

    return Container(
      width: double.infinity,
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
      decoration: const BoxDecoration(
        color: AppColors.white,
        border: Border(bottom: BorderSide(color: AppColors.line)),
      ),
      child: Row(
        children: [
          CircleAvatar(
            radius: 18,
            backgroundColor: AppColors.primarySoft,
            child: Text(
              user.initials,
              style: const TextStyle(
                fontSize: 13,
                fontWeight: FontWeight.w700,
                color: AppColors.primaryStrong,
              ),
            ),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  user.name,
                  key: const Key('home-staff-name'),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(
                    fontSize: 14,
                    fontWeight: FontWeight.w700,
                    color: AppColors.ink,
                  ),
                ),
                Text(
                  user.email,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(fontSize: 12, color: AppColors.muted),
                ),
              ],
            ),
          ),
          const SizedBox(width: 8),
          Container(
            key: const Key('home-role-badge'),
            padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
            decoration: BoxDecoration(
              color: isKasir ? AppColors.primarySoft : AppColors.infoSoft,
              borderRadius: BorderRadius.circular(999),
            ),
            child: Text(
              user.roleLabel,
              style: TextStyle(
                fontSize: 12,
                fontWeight: FontWeight.w700,
                color: isKasir ? AppColors.primaryStrong : AppColors.info,
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class _RoleDestination {
  const _RoleDestination({
    required this.label,
    required this.icon,
    required this.selectedIcon,
    required this.page,
  });

  final String label;
  final IconData icon;
  final IconData selectedIcon;
  final Widget page;
}
