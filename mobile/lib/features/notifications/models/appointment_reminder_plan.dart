class AppointmentReminderPlan {
  const AppointmentReminderPlan({
    required this.appointmentId,
    required this.serviceName,
    required this.startAt,
    required this.detailRoute,
    this.sent24h = false,
    this.sent1h = false,
  });

  final int appointmentId;
  final String serviceName;
  final DateTime startAt;
  final String detailRoute;
  final bool sent24h;
  final bool sent1h;

  AppointmentReminderPlan copyWith({
    String? serviceName,
    DateTime? startAt,
    String? detailRoute,
    bool? sent24h,
    bool? sent1h,
  }) {
    return AppointmentReminderPlan(
      appointmentId: appointmentId,
      serviceName: serviceName ?? this.serviceName,
      startAt: startAt ?? this.startAt,
      detailRoute: detailRoute ?? this.detailRoute,
      sent24h: sent24h ?? this.sent24h,
      sent1h: sent1h ?? this.sent1h,
    );
  }

  factory AppointmentReminderPlan.fromJson(Map<String, dynamic> json) {
    final appointmentIdRaw = json['appointment_id'];
    final serviceName = json['service_name'] as String?;
    final startAtRaw = json['start_at'] as String?;
    final detailRoute = json['detail_route'] as String?;

    if (appointmentIdRaw == null || serviceName == null || startAtRaw == null || detailRoute == null) {
      throw const FormatException('Missing required field in AppointmentReminderPlan JSON');
    }

    final startAt = DateTime.tryParse(startAtRaw);
    if (startAt == null) {
      throw const FormatException('Invalid start_at date format');
    }

    return AppointmentReminderPlan(
      appointmentId: (appointmentIdRaw as num).toInt(),
      serviceName: serviceName,
      startAt: startAt,
      detailRoute: detailRoute,
      sent24h: json['sent_24h'] as bool? ?? false,
      sent1h: json['sent_1h'] as bool? ?? false,
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'appointment_id': appointmentId,
      'service_name': serviceName,
      'start_at': startAt.toIso8601String(),
      'detail_route': detailRoute,
      'sent_24h': sent24h,
      'sent_1h': sent1h,
    };
  }
}
