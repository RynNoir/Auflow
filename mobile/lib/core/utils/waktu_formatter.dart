/// Ekstrak jam `HH:mm` lokal dari ISO-8601 `created_at` bila tersedia dan valid.
String? ekstrakJamSingkat(String? createdAt) {
  if (createdAt == null || createdAt.trim().isEmpty) {
    return null;
  }

  final parsed = DateTime.tryParse(createdAt.trim());
  if (parsed == null) {
    return null;
  }

  final local = parsed.toLocal();
  final hh = local.hour.toString().padLeft(2, '0');
  final mm = local.minute.toString().padLeft(2, '0');
  return '$hh:$mm';
}

/// Gabungkan `tanggal` dan jam lokal `HH:mm` dari `created_at` (mis. `2026-12-28 · 18:01`).
String formatTanggalJam(String tanggal, String? createdAt) {
  final tgl = tanggal.trim();
  final jam = ekstrakJamSingkat(createdAt);

  if (tgl.isNotEmpty && jam != null) {
    return '$tgl · $jam';
  }
  if (tgl.isNotEmpty) {
    return tgl;
  }
  return jam ?? '';
}
