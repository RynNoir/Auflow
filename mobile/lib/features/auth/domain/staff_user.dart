import 'staff_role.dart';

class CabangInfo {
  const CabangInfo({
    required this.id,
    required this.nama,
    required this.alamat,
    required this.isActive,
  });

  final int id;
  final String nama;
  final String alamat;
  final bool isActive;

  factory CabangInfo.fromJson(Map<String, dynamic> json) {
    return CabangInfo(
      id: (json['id'] as num?)?.toInt() ?? 0,
      nama: (json['nama'] as String?) ?? '',
      alamat: (json['alamat'] as String?) ?? '',
      isActive: json['is_active'] as bool? ?? false,
    );
  }
}

class StaffUser {
  const StaffUser({
    required this.id,
    required this.name,
    required this.email,
    required this.role,
    required this.roleLabel,
    required this.cabangId,
    required this.isActive,
    this.cabang,
  });

  final int id;
  final String name;
  final String email;
  final StaffRole role;
  final String roleLabel;
  final int cabangId;
  final bool isActive;
  final CabangInfo? cabang;

  String get namaCabang {
    final branchName = cabang?.nama.trim() ?? '';
    return branchName.isNotEmpty ? branchName : 'Cabang #$cabangId';
  }

  String get initials {
    final parts = name
        .trim()
        .split(RegExp(r'\s+'))
        .where((part) => part.isNotEmpty)
        .toList();
    if (parts.isEmpty) {
      return 'ST';
    }
    if (parts.length == 1) {
      return parts.first.substring(0, 1).toUpperCase();
    }
    return '${parts.first[0]}${parts.last[0]}'.toUpperCase();
  }

  /// Parse respons `user` dari API. Mengembalikan `null` bila peran bukan Kasir/Kurir,
  /// akun nonaktif, atau belum terikat ke cabang.
  static StaffUser? tryFromJson(Map<String, dynamic> json) {
    final role = StaffRole.fromApi(json['role'] as String?);
    final isActive = json['is_active'] as bool? ?? false;
    final cabangId = (json['cabang_id'] as num?)?.toInt();

    if (role == null || !isActive || cabangId == null) {
      return null;
    }

    final rawCabang = json['cabang'];
    final cabang = rawCabang is Map<String, dynamic>
        ? CabangInfo.fromJson(rawCabang)
        : null;

    return StaffUser(
      id: (json['id'] as num?)?.toInt() ?? 0,
      name: (json['name'] as String?) ?? '',
      email: (json['email'] as String?) ?? '',
      role: role,
      roleLabel: (json['role_label'] as String?) ?? role.label,
      cabangId: cabangId,
      isActive: isActive,
      cabang: cabang,
    );
  }
}
