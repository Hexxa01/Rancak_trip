import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../shared/async_panel.dart';
import '../../shared/design/components.dart';
import '../../shared/design/theme.dart';
import '../destinations/domain/catalog.dart';
import '../destinations/presentation/destination_card.dart';
import 'traveler_api.dart';

final travelerListProvider = FutureProvider.autoDispose
    .family<Json, (String, int)>((ref, key) {
      ref.watch(accountProvider);
      return ref
          .watch(travelerApiProvider)
          .request('me/${key.$1}', query: {'page': key.$2});
    });

class TravelerGate extends ConsumerWidget {
  const TravelerGate({required this.child, super.key});
  final Widget child;
  @override
  Widget build(BuildContext context, WidgetRef ref) => ref
      .watch(accountProvider)
      .when(
        loading: () => const Scaffold(body: LoadingPanel()),
        error: (_, _) => Scaffold(
          body: MessagePanel(
            'Sesi belum dapat dipulihkan.',
            onRetry: () => ref.invalidate(accountProvider),
          ),
        ),
        data: (account) {
          if (account?.role == 'WISATAWAN') return child;
          return Scaffold(
            appBar: AppBar(title: const Text('Akses Wisatawan')),
            body: RancakPageList(
              children: [
                Text(
                  account == null
                      ? 'Masuk untuk menyimpan rencana dan favorit.'
                      : 'Verifikasi email dan aktifkan peran Wisatawan dari Profil.',
                ),
                RancakButton(
                  label: account == null ? 'Masuk' : 'Buka profil',
                  onPressed: () =>
                      context.go(account == null ? '/akun/login' : '/profil'),
                ),
              ],
            ),
          );
        },
      );
}

class FavoriteActions extends ConsumerStatefulWidget {
  const FavoriteActions(this.destination, {super.key});
  final Destination destination;

  @override
  ConsumerState<FavoriteActions> createState() => _FavoriteActionsState();
}

class _FavoriteActionsState extends ConsumerState<FavoriteActions> {
  late Future<bool> favorite;
  bool busy = false;

  Future<bool> fetch() async =>
      (await ref
              .read(travelerApiProvider)
              .request(
                'me/favorites/${widget.destination.id}',
              ))['data']['favorite']
          as bool;

  @override
  void initState() {
    super.initState();
    favorite = fetch();
  }

  @override
  Widget build(BuildContext context) => FutureBuilder<bool>(
    future: favorite,
    builder: (context, result) => Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        if (result.connectionState != ConnectionState.done)
          const LinearProgressIndicator(semanticsLabel: 'Memuat status favorit')
        else if (result.hasError)
          MessagePanel(
            'Status favorit belum tersedia.',
            onRetry: () => setState(() => favorite = fetch()),
          )
        else
          RancakButton(
            label: result.data!
                ? 'Hapus dari favorit'
                : 'Simpan sebagai favorit',
            icon: result.data! ? Icons.favorite : Icons.favorite_border,
            onPressed: busy
                ? null
                : () async {
                    setState(() => busy = true);
                    try {
                      await ref
                          .read(travelerApiProvider)
                          .request(
                            'me/favorites/${widget.destination.id}',
                            method: result.data! ? 'DELETE' : 'PUT',
                          );
                      if (!mounted) return;
                      ref.invalidate(travelerListProvider);
                      setState(() => favorite = Future.value(!result.data!));
                    } catch (error) {
                      if (context.mounted) showTravelerError(context, error);
                    } finally {
                      if (mounted) setState(() => busy = false);
                    }
                  },
          ),
        RancakButton(
          label: 'Tambahkan ke perjalanan',
          outlined: true,
          onPressed: () =>
              context.push('/perjalanan', extra: widget.destination),
        ),
      ],
    ),
  );
}

void showTravelerError(BuildContext context, Object error) =>
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(
          error is TravelerError
              ? error.message
              : 'Permintaan gagal. Coba lagi.',
        ),
      ),
    );

class TravelerListScreen extends ConsumerStatefulWidget {
  const TravelerListScreen({this.favorites = false, this.add, super.key});
  final bool favorites;
  final Destination? add;
  @override
  ConsumerState<TravelerListScreen> createState() => _TravelerListScreenState();
}

class _TravelerListScreenState extends ConsumerState<TravelerListScreen> {
  int page = 1;

  @override
  Widget build(BuildContext context) {
    final key = (widget.favorites ? 'favorites' : 'itineraries', page);
    final provider = travelerListProvider(key);
    final title = widget.favorites ? 'Favorit' : 'Trip Planner';
    return Scaffold(
      appBar: AppBar(title: Text(title)),
      body: ref
          .watch(provider)
          .when(
            loading: () => const LoadingPanel(),
            error: (error, _) => MessagePanel(
              error.toString(),
              onRetry: () => ref.invalidate(provider),
            ),
            data: (response) {
              final list = records(response['data']);
              final meta = response['meta'] as Json? ?? response;
              return RancakPageList(
                children: [
                  if (!widget.favorites) ...[
                    if (widget.add case final add?)
                      Text('Pilih perjalanan untuk menambahkan ${add.name}.'),
                    RancakButton(
                      label: 'Buat perjalanan',
                      onPressed: () =>
                          context.push('/perjalanan/baru', extra: widget.add),
                    ),
                  ],
                  if (list.isEmpty)
                    EmptyPanel(
                      widget.favorites
                          ? 'Belum ada favorit.'
                          : 'Belum ada perjalanan.',
                    ),
                  for (final entry in list)
                    Padding(
                      padding: const EdgeInsets.only(bottom: RancakSpace.sm),
                      child: widget.favorites
                          ? DestinationCard(
                              Destination.fromJson(entry),
                              onTap: () =>
                                  context.push('/destinations/${entry['id']}'),
                            )
                          : Card(
                              child: ListTile(
                                title: Text(entry['name'] as String),
                                subtitle: Text(
                                  '${entry['start_date']} – ${entry['end_date']}',
                                ),
                                trailing: const Icon(RancakIcon.next),
                                onTap: () => context.push(
                                  '/perjalanan/${entry['id']}',
                                  extra: widget.add,
                                ),
                              ),
                            ),
                    ),
                  if ((meta['last_page'] as int) > 1)
                    Wrap(
                      spacing: RancakSpace.sm,
                      children: [
                        RancakButton(
                          label: 'Sebelumnya',
                          onPressed: page > 1
                              ? () => setState(() => page--)
                              : null,
                        ),
                        RancakButton(
                          label: 'Berikutnya',
                          onPressed: page < meta['last_page']
                              ? () => setState(() => page++)
                              : null,
                        ),
                      ],
                    ),
                ],
              );
            },
          ),
      bottomNavigationBar: widget.add == null
          ? GuestNavigation(widget.favorites ? 3 : 2)
          : null,
    );
  }
}

class TripScreen extends ConsumerStatefulWidget {
  const TripScreen({this.id, this.add, super.key});
  final int? id;
  final Destination? add;
  @override
  ConsumerState<TripScreen> createState() => _TripScreenState();
}

class _TripScreenState extends ConsumerState<TripScreen> {
  late Future<Json> loading;
  final form = GlobalKey<FormState>();
  var busy = false;
  bool consumedInitialDestination = false;
  Json? editing;

  @override
  void initState() {
    super.initState();
    loading = fetch();
  }

  Future<Json> fetch() async {
    final id = widget.id;
    return id == null
        ? {
            'name': '',
            'notes': '',
            'start_date': '',
            'end_date': '',
            'days': <Json>[],
          }
        : (await ref
                  .read(travelerApiProvider)
                  .request('me/itineraries/$id'))['data']
              as Json;
  }

  Future<void> save(Json plan) async {
    if (busy || !form.currentState!.validate()) return;
    form.currentState!.save();
    final removesStops = records(plan['days']).any(
      (day) =>
          ((day['date'] as String).compareTo(plan['start_date'] as String) <
                  0 ||
              (day['date'] as String).compareTo(plan['end_date'] as String) >
                  0) &&
          records(day['stops']).isNotEmpty,
    );
    if (removesStops &&
        !await confirm(
          'Hapus persinggahan di luar rentang tanggal yang baru?',
        )) {
      return;
    }
    if (!mounted || busy) return;
    setState(() => busy = true);
    try {
      final id = widget.id;
      final result = await ref
          .read(travelerApiProvider)
          .request(
            id == null ? 'me/itineraries' : 'me/itineraries/$id',
            method: id == null ? 'POST' : 'PATCH',
            body: {
              for (final key in ['name', 'start_date', 'end_date', 'notes'])
                key: plan[key],
              if (id != null) 'version': plan['version'],
              'days': [
                for (final day in records(plan['days']))
                  if ((day['date'] as String).compareTo(
                            plan['start_date'] as String,
                          ) >=
                          0 &&
                      (day['date'] as String).compareTo(
                            plan['end_date'] as String,
                          ) <=
                          0)
                    {
                      'date': day['date'],
                      'stops': [
                        for (final stop in records(day['stops']))
                          {
                            if (stop['id'] != null)
                              'id': stop['id']
                            else
                              'destination_id': stop['destination_id'],
                            'visit_time': stop['visit_time'],
                            'duration_minutes': stop['duration_minutes'],
                            'notes': stop['notes'],
                          },
                      ],
                    },
              ],
            },
          );
      if (!mounted) return;
      ref.invalidate(travelerListProvider);
      final saved = result['data'] as Json;
      if (id == null) {
        context.pushReplacement(
          '/perjalanan/${saved['id']}',
          extra: widget.add,
        );
      } else {
        setState(() => editing = saved);
        ScaffoldMessenger.of(
          context,
        ).showSnackBar(const SnackBar(content: Text('Perjalanan disimpan.')));
      }
    } catch (error) {
      if (mounted) showTravelerError(context, error);
    } finally {
      if (mounted) setState(() => busy = false);
    }
  }

  void insert(Json day, Destination destination) {
    setState(() {
      (day['stops'] as List).add({
        'destination_id': destination.id,
        'destination_name': destination.name,
        'available': true,
      });
    });
  }

  Future<void> pick(Json day, bool favorite) async {
    final destination = await context.push<Destination>(
      '/pilih-destinasi',
      extra: favorite,
    );
    if (mounted && destination != null) insert(day, destination);
  }

  Future<void> delete() async {
    if (!await confirm('Hapus perjalanan ini secara permanen?') || !mounted) {
      return;
    }
    setState(() => busy = true);
    try {
      await ref
          .read(travelerApiProvider)
          .request('me/itineraries/${widget.id}', method: 'DELETE');
      if (!mounted) return;
      ref.invalidate(travelerListProvider);
      context.go('/perjalanan');
    } catch (error) {
      if (mounted) showTravelerError(context, error);
    } finally {
      if (mounted) setState(() => busy = false);
    }
  }

  Future<bool> confirm(String prompt) async =>
      (await showDialog<bool>(
        context: context,
        builder: (dialog) => AlertDialog(
          title: Text(prompt),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(dialog, false),
              child: const Text('Batal'),
            ),
            TextButton(
              onPressed: () => Navigator.pop(dialog, true),
              child: const Text('Hapus'),
            ),
          ],
        ),
      )) ??
      false;

  Future<void> copy(Json plan) async {
    form.currentState!.save();
    final text = [
      plan['name'],
      'Jadwal WIB',
      plan['notes'],
      for (final day in records(plan['days'])) ...[
        day['date'],
        for (final stop in records(day['stops']))
          [
            stop['visit_time'],
            stop['destination_name'],
            if (stop['duration_minutes'] != null)
              '${stop['duration_minutes']} menit',
            stop['notes'],
          ].where((value) => value != null && value != '').join(' · '),
      ],
    ].where((value) => value != null && value != '').join('\n');
    await Clipboard.setData(ClipboardData(text: text));
    if (mounted) {
      ScaffoldMessenger.of(
        context,
      ).showSnackBar(const SnackBar(content: Text('Teks perjalanan disalin.')));
    }
  }

  Widget field(
    Json data,
    String key,
    String label, {
    bool required = false,
    TextInputType? keyboard,
  }) => Padding(
    padding: const EdgeInsets.only(bottom: RancakSpace.md),
    child: TextFormField(
      initialValue: data[key]?.toString(),
      enabled: !busy,
      keyboardType: keyboard,
      decoration: InputDecoration(labelText: label),
      validator: (value) =>
          required && (value?.trim().isEmpty ?? true) ? 'Wajib diisi.' : null,
      onChanged: (value) =>
          data[key] = value.trim().isEmpty ? null : value.trim(),
    ),
  );

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(
      title: Text(widget.id == null ? 'Buat perjalanan' : 'Detail perjalanan'),
    ),
    body: FutureBuilder<Json>(
      future: loading,
      builder: (context, response) {
        if (response.connectionState != ConnectionState.done) {
          return const LoadingPanel();
        }
        if (response.hasError) {
          return MessagePanel(
            response.error.toString(),
            onRetry: () => setState(() {
              editing = null;
              loading = fetch();
            }),
          );
        }
        final plan = editing ??= response.data!;
        return Form(
          key: form,
          child: RancakPageList(
            children: [
              field(plan, 'name', 'Nama perjalanan', required: true),
              field(
                plan,
                'start_date',
                'Tanggal mulai (TTTT-BB-HH)',
                required: true,
                keyboard: TextInputType.datetime,
              ),
              field(
                plan,
                'end_date',
                'Tanggal selesai (TTTT-BB-HH)',
                required: true,
                keyboard: TextInputType.datetime,
              ),
              field(plan, 'notes', 'Catatan perjalanan'),
              if (widget.id != null) ...[
                Text(
                  'Waktu setempat (WIB). Estimasi informatif: ${plan['known_cost_idr'] == null ? 'belum diketahui' : 'Rp ${plan['known_cost_idr']}'}. Harga belum diketahui: ${plan['unknown_price_count']}.',
                ),
                for (final warning in records(plan['warnings']))
                  Text(
                    '${warning['date']}: ${warning['message']}',
                    style: const TextStyle(color: RancakColor.error),
                  ),
                for (final day in records(plan['days'])) dayCard(day),
              ],
              RancakButton(
                label: busy ? 'Memproses…' : 'Simpan perjalanan',
                onPressed: busy ? null : () => save(plan),
              ),
              if (widget.id != null) ...[
                RancakButton(
                  label: 'Muat ulang perjalanan',
                  outlined: true,
                  onPressed: busy
                      ? null
                      : () => setState(() {
                          editing = null;
                          loading = fetch();
                        }),
                ),
                RancakButton(
                  label: 'Salin perjalanan',
                  outlined: true,
                  onPressed: busy ? null : () => copy(plan),
                ),
                RancakButton(
                  label: 'Hapus perjalanan',
                  outlined: true,
                  onPressed: busy ? null : delete,
                ),
              ],
            ],
          ),
        );
      },
    ),
  );

  Widget dayCard(Json day) {
    final stops = day['stops'] as List;
    final incoming = consumedInitialDestination ? null : widget.add;
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(RancakSpace.lg),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text(
              day['date'] as String,
              style: Theme.of(context).textTheme.titleLarge,
            ),
            if (incoming != null)
              RancakButton(
                label: 'Tambahkan ${incoming.name}',
                onPressed: busy
                    ? null
                    : () {
                        consumedInitialDestination = true;
                        insert(day, incoming);
                      },
              ),
            RancakButton(
              label: 'Pilih dari destinasi',
              outlined: true,
              onPressed: busy ? null : () => pick(day, false),
            ),
            RancakButton(
              label: 'Pilih dari favorit',
              outlined: true,
              onPressed: busy ? null : () => pick(day, true),
            ),
            for (var i = 0; i < stops.length; i++) stopFields(stops, i),
          ],
        ),
      ),
    );
  }

  Widget stopFields(List stops, int index) {
    final stop = stops[index] as Json;
    void move(int target) => setState(() {
      stops[index] = stops[target];
      stops[target] = stop;
    });
    return Column(
      key: ObjectKey(stop),
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Text(
          '${index + 1}. ${stop['destination_name']}${stop['available'] == true ? '' : ' · Tidak tersedia'}',
        ),
        field(
          stop,
          'visit_time',
          'Waktu (JJ:MM)',
          keyboard: TextInputType.datetime,
        ),
        field(
          stop,
          'duration_minutes',
          'Durasi (menit)',
          keyboard: TextInputType.number,
        ),
        field(stop, 'notes', 'Catatan kunjungan'),
        Wrap(
          children: [
            if (index > 0)
              IconButton(
                tooltip: 'Naikkan urutan',
                icon: const Icon(Icons.arrow_upward),
                onPressed: busy ? null : () => move(index - 1),
              ),
            if (index + 1 < stops.length)
              IconButton(
                tooltip: 'Turunkan urutan',
                icon: const Icon(Icons.arrow_downward),
                onPressed: busy ? null : () => move(index + 1),
              ),
            IconButton(
              tooltip: 'Hapus persinggahan',
              icon: const Icon(Icons.delete_outline),
              onPressed: busy
                  ? null
                  : () async {
                      if (await confirm('Hapus persinggahan ini?') && mounted) {
                        setState(() => stops.remove(stop));
                      }
                    },
            ),
          ],
        ),
      ],
    );
  }
}

class PickDestinationScreen extends ConsumerStatefulWidget {
  const PickDestinationScreen({required this.favorite, super.key});
  final bool favorite;

  @override
  ConsumerState<PickDestinationScreen> createState() =>
      _PickDestinationScreenState();
}

class _PickDestinationScreenState extends ConsumerState<PickDestinationScreen> {
  int page = 1;
  late Future<Json> loading;

  @override
  void initState() {
    super.initState();
    loading = fetch();
  }

  Future<Json> fetch() => ref
      .read(travelerApiProvider)
      .request(
        widget.favorite ? 'me/favorites' : 'destinations',
        query: {'page': page},
      );

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(
      title: Text(widget.favorite ? 'Pilih favorit' : 'Pilih destinasi'),
    ),
    body: FutureBuilder<Json>(
      future: loading,
      builder: (context, snapshot) {
        if (snapshot.connectionState != ConnectionState.done) {
          return const LoadingPanel();
        }
        if (snapshot.hasError) {
          return MessagePanel(
            snapshot.error.toString(),
            onRetry: () => setState(() => loading = fetch()),
          );
        }
        final data = snapshot.data!;
        final list = records(data['data']);
        final last = data['meta']['last_page'] as int;
        return RancakPageList(
          children: [
            if (list.isEmpty) const EmptyPanel('Belum ada destinasi.'),
            for (final row in list)
              DestinationCard(
                Destination.fromJson(row),
                onTap: () => context.pop(Destination.fromJson(row)),
              ),
            Wrap(
              spacing: RancakSpace.sm,
              children: [
                if (page > 1)
                  RancakButton(
                    label: 'Sebelumnya',
                    onPressed: () => setState(() {
                      page--;
                      loading = fetch();
                    }),
                  ),
                if (page < last)
                  RancakButton(
                    label: 'Berikutnya',
                    onPressed: () => setState(() {
                      page++;
                      loading = fetch();
                    }),
                  ),
              ],
            ),
          ],
        );
      },
    ),
  );
}
