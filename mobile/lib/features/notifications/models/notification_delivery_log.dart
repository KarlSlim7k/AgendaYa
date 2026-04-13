class NotificationDeliveryLog {
  const NotificationDeliveryLog({
    required this.id,
    required this.channel,
    required this.event,
    required this.status,
    required this.createdAt,
    this.appointmentId,
    this.message,
    this.metadata = const <String, dynamic>{},
  });

  final String id;
  final int? appointmentId;
  final String channel;
  final String event;
  final String status;
  final String? message;
  final DateTime createdAt;
  final Map<String, dynamic> metadata;

  factory NotificationDeliveryLog.fromJson(Map<String, dynamic> json) {
    final idRaw = json['id'];
    final channelRaw = json['channel'];
    final eventRaw = json['event'];
    final statusRaw = json['status'];
    final createdAtRaw = json['created_at'];

    if (idRaw == null || channelRaw == null || eventRaw == null || statusRaw == null) {
      throw const FormatException('Missing required field in NotificationDeliveryLog JSON');
    }

    final createdAt = createdAtRaw is String ? DateTime.tryParse(createdAtRaw) : null;
    if (createdAtRaw != null && createdAt == null) {
      throw const FormatException('Invalid created_at date format');
    }

    Map<String, dynamic> metadata = <String, dynamic>{};
    final metadataRaw = json['metadata'];
    if (metadataRaw is Map) {
      metadata = Map<String, dynamic>.from(metadataRaw);
    }

    return NotificationDeliveryLog(
      id: idRaw as String,
      appointmentId: (json['appointment_id'] as num?)?.toInt(),
      channel: channelRaw as String,
      event: eventRaw as String,
      status: statusRaw as String,
      message: json['message'] as String?,
      createdAt: createdAt ?? DateTime.now(),
      metadata: metadata,
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'appointment_id': appointmentId,
      'channel': channel,
      'event': event,
      'status': status,
      'message': message,
      'created_at': createdAt.toIso8601String(),
      'metadata': metadata,
    };
  }
}
