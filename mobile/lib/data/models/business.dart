import 'business_location.dart';

int? _parseNum(dynamic value) {
  if (value == null) return null;
  if (value is num) return value.toInt();
  if (value is String) return int.tryParse(value);
  return null;
}

class Business {
  final int id;
  final String nombre;
  final String? descripcion;
  final String telefono;
  final String email;
  final String categoria;
  final String estado;
  final List<BusinessLocation> locations;
  final int? totalServices;
  final int? totalEmployees;
  final DateTime? createdAt;

  Business({
    required this.id,
    required this.nombre,
    this.descripcion,
    required this.telefono,
    required this.email,
    required this.categoria,
    required this.estado,
    this.locations = const [],
    this.totalServices,
    this.totalEmployees,
    this.createdAt,
  });

  factory Business.fromJson(Map<String, dynamic> json) {
    final locationsRaw = json['locations'];

    return Business(
      id: (json['id'] as num?)?.toInt() ?? 0,
      nombre: (json['nombre'] ?? 'Negocio') as String,
      descripcion: json['descripcion'] as String?,
      telefono: (json['telefono'] ?? '') as String,
      email: (json['email'] ?? '') as String,
      categoria: (json['categoria'] ?? 'otro') as String,
      estado: (json['estado'] ?? 'pending') as String,
      locations: locationsRaw is List
        ? locationsRaw
          .whereType<Map<String, dynamic>>()
          .map(BusinessLocation.fromJson)
              .toList()
          : [],
      totalServices: _parseNum(json['total_services']),
      totalEmployees: _parseNum(json['total_employees']),
      createdAt: json['created_at'] != null
          ? DateTime.parse(json['created_at'] as String)
          : null,
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'nombre': nombre,
      'descripcion': descripcion,
      'telefono': telefono,
      'email': email,
      'categoria': categoria,
      'estado': estado,
      'locations': locations.map((loc) => loc.toJson()).toList(),
      'total_services': totalServices,
      'total_employees': totalEmployees,
      'created_at': createdAt?.toIso8601String(),
    };
  }

  Business copyWith({
    int? id,
    String? nombre,
    String? descripcion,
    String? telefono,
    String? email,
    String? categoria,
    String? estado,
    List<BusinessLocation>? locations,
    int? totalServices,
    int? totalEmployees,
    DateTime? createdAt,
  }) {
    return Business(
      id: id ?? this.id,
      nombre: nombre ?? this.nombre,
      descripcion: descripcion ?? this.descripcion,
      telefono: telefono ?? this.telefono,
      email: email ?? this.email,
      categoria: categoria ?? this.categoria,
      estado: estado ?? this.estado,
      locations: locations ?? this.locations,
      totalServices: totalServices ?? this.totalServices,
      totalEmployees: totalEmployees ?? this.totalEmployees,
      createdAt: createdAt ?? this.createdAt,
    );
  }
}
