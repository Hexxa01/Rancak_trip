class Region {
  final int id;
  final String name;
  const Region(this.id, this.name);
  factory Region.fromJson(Map<String, dynamic> json) =>
      Region(json['id'] as int, json['name'] as String);
}

class Category {
  final String slug;
  final String name;
  const Category(this.slug, this.name);
  factory Category.fromJson(Map<String, dynamic> json) =>
      Category(json['slug'] as String, json['name'] as String);
}

class OpeningHour {
  final int weekday;
  final String? opensAt;
  final String? closesAt;
  final bool isClosed;
  OpeningHour.fromJson(Map<String, dynamic> json)
    : weekday = json['weekday'] as int,
      opensAt = json['opens_at'] as String?,
      closesAt = json['closes_at'] as String?,
      isClosed = json['is_closed'] as bool;
  String get label {
    const days = [
      'Senin',
      'Selasa',
      'Rabu',
      'Kamis',
      'Jumat',
      'Sabtu',
      'Minggu',
    ];
    final day = weekday >= 1 && weekday <= 7
        ? days[weekday - 1]
        : 'Hari tidak tersedia';
    return '$day: ${isClosed ? 'Tutup' : '${opensAt?.substring(0, 5) ?? '—'} – ${closesAt?.substring(0, 5) ?? '—'}'}';
  }
}

class Destination {
  final int id;
  final String name, summary, description, address, status;
  final int ratingCount;
  final num? ratingAverage;
  final Region region;
  final Category category;
  final bool isDemo;
  final String? reason, mapsUrl, updatedByRole, contact, additionalCosts;
  final num? latitude, longitude, price;
  final DateTime? updatedAt, estimatedReopenAt;
  final List<Map<String, dynamic>> media;
  final List<String> facilities;
  final List<OpeningHour> openingHours;
  Destination.fromJson(Map<String, dynamic> json)
    : id = json['id'] as int,
      ratingCount = json['rating_count'] as int? ?? 0,
      ratingAverage = json['rating_average'] as num?,
      name = json['name'] as String,
      summary = json['summary'] as String? ?? '',
      description = json['description'] as String? ?? '',
      address = json['address'] as String? ?? '',
      region = Region.fromJson(json['region'] as Map<String, dynamic>),
      category = Category.fromJson(json['category'] as Map<String, dynamic>),
      status = json['operation_status'] as String,
      isDemo = json['is_demo'] as bool? ?? false,
      reason = json['status_reason'] as String?,
      latitude = json['latitude'] as num?,
      longitude = json['longitude'] as num?,
      price = json['indicative_price_idr'] as num?,
      contact = json['contact'] as String?,
      additionalCosts = json['additional_costs'] as String?,
      mapsUrl = json['google_maps_url'] as String?,
      updatedByRole = json['status_updated_by_role'] as String?,
      updatedAt = DateTime.tryParse(json['status_updated_at'] as String? ?? ''),
      estimatedReopenAt = DateTime.tryParse(
        json['estimated_reopen_at'] as String? ?? '',
      ),
      media = (json['media'] as List? ?? []).cast<Map<String, dynamic>>(),
      facilities = (json['facilities'] as List? ?? [])
          .map((f) => (f as Map<String, dynamic>)['name'] as String)
          .toList(),
      openingHours = (json['opening_hours'] as List? ?? [])
          .map((h) => OpeningHour.fromJson(h as Map<String, dynamic>))
          .toList();
}

class CatalogFilter {
  final String search;
  final int? regionId, minRating;
  final String? category, status;
  final int page;
  const CatalogFilter({
    this.search = '',
    this.regionId,
    this.minRating,
    this.category,
    this.status,
    this.page = 1,
  });
  Map<String, dynamic> get query => {
    'page': page,
    'per_page': 12,
    if (search.isNotEmpty) 'search': search,
    if (minRating != null) 'min_rating': minRating,
    if (regionId != null) 'region_id': regionId,
    if (category != null) 'category': category,
    if (status != null) 'status': status,
  };
  @override
  bool operator ==(Object other) =>
      other is CatalogFilter &&
      search == other.search &&
      regionId == other.regionId &&
      minRating == other.minRating &&
      category == other.category &&
      status == other.status &&
      page == other.page;
  @override
  int get hashCode =>
      Object.hash(search, regionId, category, status, page, minRating);
}

class DestinationPage {
  final List<Destination> items;
  final int page, lastPage, total;
  const DestinationPage(
    this.items, {
    this.page = 1,
    this.lastPage = 1,
    this.total = 0,
  });
}

String statusLabel(String value) => switch (value) {
  'OPEN' => 'Buka',
  'TEMPORARILY_CLOSED' => 'Tutup Sementara',
  'UNDER_MAINTENANCE' => 'Dalam Perawatan',
  _ => 'Status belum tersedia',
};
// A second boundary on external navigation. The API only supplies approved URLs.
bool isAllowedMapsUrl(String? value) {
  if (value == null || RegExp(r'[\\\x00-\x20]').hasMatch(value)) {
    return false;
  }
  final uri = Uri.tryParse(value);
  if (uri == null ||
      uri.scheme != 'https' ||
      uri.userInfo.isNotEmpty ||
      (uri.hasPort && uri.port != 443)) {
    return false;
  }
  if (uri.host == 'maps.google.com' || uri.host == 'maps.app.goo.gl') {
    return true;
  }
  return (uri.host == 'www.google.com' || uri.host == 'goo.gl') &&
      (uri.path == '/maps' || uri.path.startsWith('/maps/'));
}
