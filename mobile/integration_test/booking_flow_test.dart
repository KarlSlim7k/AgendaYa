import 'package:agenda_ya/main.dart' as app;
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:integration_test/integration_test.dart';
import 'package:intl/date_symbol_data_local.dart';
import 'package:intl/intl.dart';

/// Test E2E del flujo de reserva de citas.
///
/// Flujo: Login → Lista negocios → Detalle negocio → Reservar → Validación
void main() {
  IntegrationTestWidgetsFlutterBinding.ensureInitialized();

  const businessListGridKey = Key('business-list-grid');
  const businessListErrorKey = Key('business-list-error');
  const businessListEmptyKey = Key('business-list-empty');
  const businessListSearchFieldKey = Key('business-list-search-field');
  const businessDetailContentKey = Key('business-detail-content');
  const businessDetailErrorKey = Key('business-detail-error');
  const bookingConfirmButtonKey = Key('booking-confirm-button');

  setUpAll(() async {
    Intl.defaultLocale = 'es_MX';
    await initializeDateFormatting('es_MX', null);
  });

  Finder findBusinessCards() {
    return find.byWidgetPredicate(
      (widget) =>
          widget.key is ValueKey &&
          (widget.key as ValueKey).value is String &&
          ((widget.key as ValueKey).value as String).startsWith('business-card-'),
      description: 'business cards',
    );
  }

  Finder findReserveButtons() {
    return find.byWidgetPredicate(
      (widget) =>
          widget.key is ValueKey &&
          (widget.key as ValueKey).value is String &&
          ((widget.key as ValueKey).value as String)
              .startsWith('service-reserve-button-'),
      description: 'service reserve buttons',
    );
  }

  Future<void> pumpUntil(
    WidgetTester tester,
    bool Function() condition, {
    Duration timeout = const Duration(seconds: 15),
    Duration step = const Duration(milliseconds: 300),
  }) async {
    if (condition()) return;
    final end = DateTime.now().add(timeout);
    while (DateTime.now().isBefore(end)) {
      await tester.pump(step);
      if (condition()) return;
    }
    await tester.pump(step);
  }

  Future<void> waitForBusinessListReady(WidgetTester tester) async {
    expect(find.text('Negocios'), findsAtLeastNWidgets(1));

    await pumpUntil(
      tester,
      () =>
          find.byKey(businessListGridKey).evaluate().isNotEmpty ||
          find.byKey(businessListErrorKey).evaluate().isNotEmpty ||
          find.byKey(businessListEmptyKey).evaluate().isNotEmpty,
    );

    expect(
      find.byKey(businessListErrorKey),
      findsNothing,
      reason: 'La pantalla de negocios quedó en error.',
    );

    await pumpUntil(
      tester,
      () => findBusinessCards().evaluate().isNotEmpty,
      timeout: const Duration(seconds: 15),
    );
  }

  Future<void> ensureLoggedIn(WidgetTester tester) async {
    if (find.text('Iniciar Sesión').evaluate().isEmpty) return;

    await tester.enterText(
      find.widgetWithText(TextFormField, 'Email'),
      'test@example.com',
    );
    await tester.enterText(
      find.widgetWithText(TextFormField, 'Contraseña'),
      'password123',
    );
    await tester.tap(find.widgetWithText(ElevatedButton, 'Iniciar Sesión'));
    await pumpUntil(
      tester,
      () => find.text('Negocios').evaluate().isNotEmpty,
      timeout: const Duration(seconds: 20),
    );
  }

  Future<void> startAppAndOpenBusinessList(WidgetTester tester) async {
    app.main();
    await tester.pumpAndSettle(const Duration(seconds: 2));
    await ensureLoggedIn(tester);
    await waitForBusinessListReady(tester);
  }

  group('Booking Flow E2E Tests', () {
    testWidgets('Debe navegar a business list después de login', (tester) async {
      await startAppAndOpenBusinessList(tester);
      expect(findBusinessCards(), findsAtLeastNWidgets(1));
    });

    testWidgets('Debe mostrar detalle con servicios al entrar a un negocio',
        (tester) async {
      await startAppAndOpenBusinessList(tester);

      // Tap en el primer negocio de la lista
      final cards = findBusinessCards();
      expect(cards, findsAtLeastNWidgets(1));
      await tester.ensureVisible(cards.first);
      await tester.tap(cards.first);
      await tester.pumpAndSettle(const Duration(seconds: 3));

      // Verificar que cargó el detalle
      await pumpUntil(
        tester,
        () =>
            find.byKey(businessDetailContentKey).evaluate().isNotEmpty ||
            find.byKey(businessDetailErrorKey).evaluate().isNotEmpty,
      );

      expect(
        find.byKey(businessDetailErrorKey),
        findsNothing,
        reason: 'El detalle del negocio quedó en error.',
      );

      // Verificar que muestra servicios
      final reserveButtons = findReserveButtons();
      expect(
        reserveButtons,
        findsAtLeastNWidgets(1),
        reason: 'No se mostraron servicios reservables.',
      );
    });

    testWidgets('Debe validar reserva sin slot seleccionado', (tester) async {
      await startAppAndOpenBusinessList(tester);

      // Entrar a un negocio
      final cards = findBusinessCards();
      await tester.ensureVisible(cards.first);
      await tester.tap(cards.first);
      await tester.pumpAndSettle(const Duration(seconds: 3));

      await pumpUntil(
        tester,
        () => find.byKey(businessDetailContentKey).evaluate().isNotEmpty,
      );

      // Tap en "Reservar" del primer servicio
      final reserveButtons = findReserveButtons();
      expect(reserveButtons, findsAtLeastNWidgets(1));
      await tester.ensureVisible(reserveButtons.first);
      await tester.tap(reserveButtons.first);
      await tester.pumpAndSettle(const Duration(seconds: 2));

      // Verificar que abrió la pantalla de reserva
      expect(find.text('Reservar Cita'), findsAtLeastNWidgets(1));

      // Scroll al botón de confirmar
      final confirmButton = find.byKey(bookingConfirmButtonKey);
      await tester.ensureVisible(confirmButton);
      await tester.tap(confirmButton);
      await tester.pumpAndSettle();

      // Verificar validación
      expect(find.text('Selecciona una fecha y hora'), findsOneWidget);
    });
  });
}
