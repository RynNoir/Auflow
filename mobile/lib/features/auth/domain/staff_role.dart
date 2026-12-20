/// Peran staf yang diizinkan mengakses aplikasi Android Auflow (PRD §4, §7.J).
enum StaffRole {
  kasir('kasir', 'Kasir'),
  kurir('kurir', 'Kurir');

  const StaffRole(this.apiValue, this.label);

  final String apiValue;
  final String label;

  static StaffRole? fromApi(String? value) {
    if (value == null) {
      return null;
    }
    for (final role in values) {
      if (role.apiValue == value) {
        return role;
      }
    }
    return null;
  }
}
