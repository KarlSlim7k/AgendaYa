class Service {
  final int id;
  final int businessId;
  final String nombre;
  final String? descripcion;
  final int duracionMinutos;
  final double precio;
  final int bufferPreMinutos;
  final int bufferPostMinutos;
  final bool activo;
  final Map<String, dynamic>? meta;

  Service({
    required this.id,
    required this.businessId,
    required this.nombre,
    this.descripcion,
    required this.duracionMinutos,
    required this.precio,
    this.bufferPreMinutos = 0,
    this.bufferPostMinutos = 0,
    required this.activo,
    this.meta,
  });

  factory Service.fromJson(Map<String, dynamic> json) {
    final activoRaw = json['activo'];

    return Service(
      id: _toInt(json['id']) ?? 0,
      businessId: _toInt(json['business_id']) ?? 0,
      nombre: (json['nombre'] ?? 'Servicio') as String,
      descripcion: json['descripcion'] as String?,
      duracionMinutos: _toInt(json['duracion_minutos']) ?? 0,
      precio: _toDouble(json['precio']) ?? 0,
      bufferPreMinutos: _toInt(json['buffer_pre_minutos']) ?? 0,
      bufferPostMinutos: _toInt(json['buffer_post_minutos']) ?? 0,
      activo: activoRaw is bool
          ? activoRaw
          : ((_toInt(activoRaw)) ?? 1) == 1,
      meta: json['meta'] as Map<String, dynamic>?,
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
      'business_id': businessId,
      'nombre': nombre,
      'descripcion': descripcion,
      'duracion_minutos': duracionMinutos,
      'precio': precio,
      'buffer_pre_minutos': bufferPreMinutos,
      'buffer_post_minutos': bufferPostMinutos,
      'activo': activo,
      'meta': meta,
    };
  }

  String get precioFormateado => '\$${precio.toStringAsFixed(2)}';
  String get duracionFormateada => '$duracionMinutos min';

  Service copyWith({
    int? id,
    int? businessId,
    String? nombre,
    String? descripcion,
    int? duracionMinutos,
    double? precio,
    int? bufferPreMinutos,
    int? bufferPostMinutos,
    bool? activo,
    Map<String, dynamic>? meta,
  }) {
    return Service(
      id: id ?? this.id,
      businessId: businessId ?? this.businessId,
      nombre: nombre ?? this.nombre,
      descripcion: descripcion ?? this.descripcion,
      duracionMinutos: duracionMinutos ?? this.duracionMinutos,
      precio: precio ?? this.precio,
      bufferPreMinutos: bufferPreMinutos ?? this.bufferPreMinutos,
      bufferPostMinutos: bufferPostMinutos ?? this.bufferPostMinutos,
      activo: activo ?? this.activo,
      meta: meta ?? this.meta,
    );
  }
}
