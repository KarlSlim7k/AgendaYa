class BusinessLocation {
  final int id;
  final String nombre;
  final String direccion;
  final String ciudad;
  final String estado;
  final String codigoPostal;
  final String? telefono;
  final double? latitud;
  final double? longitud;
  final bool activo;

  BusinessLocation({
    required this.id,
    required this.nombre,
    required this.direccion,
    required this.ciudad,
    required this.estado,
    required this.codigoPostal,
    this.telefono,
    this.latitud,
    this.longitud,
    required this.activo,
  });

  factory BusinessLocation.fromJson(Map<String, dynamic> json) {
    final activoRaw = json['activo'];

    return BusinessLocation(
      id: _toInt(json['id']) ?? 0,
      nombre: (json['nombre'] ?? 'Sucursal') as String,
      direccion: (json['direccion'] ?? '') as String,
      ciudad: (json['ciudad'] ?? '') as String,
      estado: (json['estado'] ?? json['estado_geografico'] ?? '') as String,
      codigoPostal: (json['codigo_postal'] ?? '') as String,
      telefono: json['telefono'] as String?,
      latitud: _toDouble(json['latitud']),
      longitud: _toDouble(json['longitud']),
      activo: activoRaw is bool
          ? activoRaw
          : ((_toInt(activoRaw)) ?? 1) == 1,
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

  static double? _toDouble(dynamic v) {
    if (v == null) return null;
    if (v is double) return v;
    if (v is int) return v.toDouble();
    if (v is String) return double.tryParse(v);
    if (v is num) return v.toDouble();
    return null;
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'nombre': nombre,
      'direccion': direccion,
      'ciudad': ciudad,
      'estado': estado,
      'codigo_postal': codigoPostal,
      'telefono': telefono,
      'latitud': latitud,
      'longitud': longitud,
      'activo': activo,
    };
  }

  String get direccionCompleta => '$direccion, $ciudad, $estado $codigoPostal';
}
