import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:provider/provider.dart';
import 'package:voom_delivery_app/screens/home/product_catalog_screen.dart';
import 'package:voom_delivery_app/services/api_client.dart';
import 'package:voom_delivery_app/services/delivery_service.dart';

void main() {
  testWidgets('ajout rapide au panier et modification de la quantité',
      (tester) async {
    Map<String, dynamic>? requestedProducts;
    final api = ApiClient(
      httpClient: MockClient((request) async {
        if (request.url.path.endsWith('/subcategories')) {
          return http.Response(
            jsonEncode({
              'data': [
                {'id': 4, 'name': 'Légumes'},
              ],
              'has_packs': false,
              'has_others': false,
            }),
            200,
            headers: {'content-type': 'application/json'},
          );
        }
        requestedProducts = request.url.queryParameters;
        return http.Response(
          jsonEncode({
            'data': [
              {
                'id': 12,
                'category': 'agro',
                'subcategory_id': 4,
                'type': 'product',
                'name': 'Tomate fraîche',
                'price': 500,
                'unit': 'kg',
                'image_url': null,
                'video_url': null,
                'vendor_name': 'Marché de Bè',
                'pickup_address': 'Marché de Bè',
                'items': [],
              },
            ],
          }),
          200,
          headers: {'content-type': 'application/json'},
        );
      }),
    );

    await tester.pumpWidget(
      Provider<DeliveryService>.value(
        value: DeliveryService(api),
        child: const MaterialApp(
            home: ProductCatalogScreen(category: ProductCategory.agro)),
      ),
    );
    await tester.pumpAndSettle();

    expect(find.text('Tout'), findsNothing);
    expect(find.text('Légumes'), findsOneWidget);
    expect(requestedProducts?['subcategory_id'], '4');

    await tester.tap(find.byIcon(Icons.add));
    await tester.pumpAndSettle();
    expect(find.textContaining('Voir le panier'), findsOneWidget);

    await tester.tap(find.textContaining('Voir le panier'));
    await tester.pumpAndSettle();
    expect(find.text('Mon panier'), findsOneWidget);
    expect(find.text('Tomate fraîche'), findsNWidgets(2));

    await tester.tap(find.byTooltip('Augmenter la quantité'));
    await tester.pumpAndSettle();
    expect(find.text('2'), findsOneWidget);
  });
}
