class Appointment {
  final int id;
  final int businessId;
  final int userId;
  final int serviceId;
  final int employeeId;
  final DateTime fechaHoraInicio;
  final DateTime fechaHoraFin;
  final String estado;
  final String? notasCliente;
  final String? notasInternas;
  final String? motivoCancelacion;
  final String? codigoConfirmacion;
  final Map<String, dynamic>? customData;
  final DateTime createdAt;

  // Relationships (cuando están eager loaded)
  final String? businessName;
  final String? serviceName;
  final String? employeeName;

  Appointment({
    required this.id,
    required this.businessId,
    required this.userId,
    required this.serviceId,
    required this.employeeId,
    required this.fechaHoraInicio,
    required this.fechaHoraFin,
    required this.estado,
    this.notasCliente,
    this.notasInternas,
    this.motivoCancelacion,
    this.codigoConfirmacion,
    this.customData,
    required this.createdAt,
    this.businessName,
    this.serviceName,
    this.employeeName,
  });

  factory Appointment.fromJson(Map<String, dynamic> json) {
    final customDataRaw = json['custom_data'];
    final customData = customDataRaw is Map<String, dynamic>
        ? customDataRaw
        : (customDataRaw is Map ? Map<String, dynamic>.from(customDataRaw) : null);

    final businessJson = json['business'];
    final serviceJson = json['service'];
    final employeeJson = json['employee'];

    return Appointment(
      id: json['id'] as int,
      businessId: json['business_id'] as int,
      userId: json['user_id'] as int,
      serviceId: json['service_id'] as int,
      employeeId: json['employee_id'] as int,
      fechaHoraInicio: DateTime.parse(json['fecha_hora_inicio'] as String),
      fechaHoraFin: DateTime.parse(json['fecha_hora_fin'] as String),
      estado: json['estado'] as String,
      notasCliente: json['notas_cliente'] as String?,
      notasInternas: json['notas_internas'] as String?,
      motivoCancelacion: json['motivo_cancelacion'] as String?,
      codigoConfirmacion: json['codigo_confirmacion'] as String?,
      customData: customData,
      createdAt: DateTime.parse(json['created_at'] as String),
      businessName: businessJson is Map ? businessJson['nombre'] as String? : null,
      serviceName: serviceJson is Map ? serviceJson['nombre'] as String? : null,
      employeeName: employeeJson is Map ? employeeJson['nombre'] as String? : null,
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'business_id': businessId,
      'user_id': userId,
      'service_id': serviceId,
      'employee_id': employeeId,
      'fecha_hora_inicio': fechaHoraInicio.toIso8601String(),
      'fecha_hora_fin': fechaHoraFin.toIso8601String(),
      'estado': estado,
      'notas_cliente': notasCliente,
      'notas_internas': notasInternas,
      'motivo_cancelacion': motivoCancelacion,
      'codigo_confirmacion': codigoConfirmacion,
      'custom_data': customData,
      'created_at': createdAt.toIso8601String(),
    };
  }

  Appointment copyWith({
    int? id,
    int? businessId,
    int? userId,
    int? serviceId,
    int? employeeId,
    DateTime? fechaHoraInicio,
    DateTime? fechaHoraFin,
    String? estado,
    String? notasCliente,
    String? notasInternas,
    String? motivoCancelacion,
    String? codigoConfirmacion,
    Map<String, dynamic>? customData,
    DateTime? createdAt,
    String? businessName,
    String? serviceName,
    String? employeeName,
  }) {
    return Appointment(
      id: id ?? this.id,
      businessId: businessId ?? this.businessId,
      userId: userId ?? this.userId,
      serviceId: serviceId ?? this.serviceId,
      employeeId: employeeId ?? this.employeeId,
      fechaHoraInicio: fechaHoraInicio ?? this.fechaHoraInicio,
      fechaHoraFin: fechaHoraFin ?? this.fechaHoraFin,
      estado: estado ?? this.estado,
      notasCliente: notasCliente ?? this.notasCliente,
      notasInternas: notasInternas ?? this.notasInternas,
      motivoCancelacion: motivoCancelacion ?? this.motivoCancelacion,
      codigoConfirmacion: codigoConfirmacion ?? this.codigoConfirmacion,
      customData: customData ?? this.customData,
      createdAt: createdAt ?? this.createdAt,
      businessName: businessName ?? this.businessName,
      serviceName: serviceName ?? this.serviceName,
      employeeName: employeeName ?? this.employeeName,
    );
  }

  bool get isPending => estado == 'pending';
  bool get isConfirmed => estado == 'confirmed';
  bool get isCancelled => estado == 'cancelled';
  bool get isCompleted => estado == 'completed';
  bool get canCancel => isPending || isConfirmed;
}
