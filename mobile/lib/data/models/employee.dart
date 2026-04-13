class Employee {
  final int id;
  final String nombre;
  final String? email;
  final String? telefono;
  final String? fotoUrl;

  const Employee({
    required this.id,
    required this.nombre,
    this.email,
    this.telefono,
    this.fotoUrl,
  });

  factory Employee.fromJson(Map<String, dynamic> json) {
    return Employee(
      id: _toInt(json['id']) ?? 0,
      nombre: (json['nombre'] ?? json['name'] ?? 'Sin nombre') as String,
      email: json['email'] as String?,
      telefono: json['telefono'] as String?,
      fotoUrl: (json['foto_url'] ?? json['avatar_url'] ?? json['foto']) as String?,
    );
  }

  static int? _toInt(dynamic v) {
    if (v == null) return null;
    if (v is int) return v;
    if (v is double) return v.toInt();
    if (v is String) return int.tryParse(v);
    if (v is num) return v.toInt();
    return null;
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'nombre': nombre,
      'email': email,
      'telefono': telefono,
      'foto_url': fotoUrl,
    };
  }

  Employee copyWith({
    int? id,
    String? nombre,
    String? email,
    String? telefono,
    String? fotoUrl,
  }) {
    return Employee(
      id: id ?? this.id,
      nombre: nombre ?? this.nombre,
      email: email ?? this.email,
      telefono: telefono ?? this.telefono,
      fotoUrl: fotoUrl ?? this.fotoUrl,
    );
  }
}
