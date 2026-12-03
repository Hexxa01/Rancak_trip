import '../ecosystem/ecosystem_screen.dart';
import 'dart:math';
import 'dart:io';
import 'package:dio/dio.dart';
import 'package:file_selector/file_selector.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:video_player/video_player.dart';
import '../traveler/traveler_api.dart';
import '../traveler/account_screen.dart';
import '../../shared/async_panel.dart';

final businessData = FutureProvider.autoDispose.family<Json, String>((
  ref,
  path,
) {
  ref.watch(accountProvider);
  return ref.watch(travelerApiProvider).request(path);
});
Uri mediaUri(TravelerApi api, String path) =>
    Uri.parse(api.dio.options.baseUrl).resolve(path);

class PublishedGallery extends ConsumerWidget {
  const PublishedGallery(this.items, {super.key});
  final List<Json> items;
  @override
  Widget build(BuildContext context, WidgetRef ref) {
    if (items.isEmpty) {
      return const Text('Belum ada media yang dipublikasikan.');
    }
    final api = ref.watch(travelerApiProvider);
    return Column(
      children: [
        for (final m in items)
          Card(
            child: ListTile(
              leading: Image.network(
                mediaUri(api, m['thumbnail']).toString(),
                width: 64,
                height: 64,
                fit: BoxFit.cover,
                errorBuilder: (_, _, _) =>
                    const Icon(Icons.broken_image_outlined),
              ),
              trailing: IconButton(
                tooltip: 'Laporkan media',
                icon: const Icon(Icons.flag_outlined),
                onPressed: () => Navigator.of(context).push(
                  MaterialPageRoute<void>(
                    builder: (_) => EcosystemScreen(
                      mode: 'report',
                      resourceType: 'media',
                      resourceId: m['id'],
                    ),
                  ),
                ),
              ),
              subtitle: m['cover'] == true ? const Text('Foto sampul') : null,
              title: Text(
                m['caption'] ??
                    m['alt'] ??
                    (m['type'] == 'video' ? 'Putar video' : 'Lihat foto'),
              ),
              onTap: () => Navigator.of(context).push(
                MaterialPageRoute<void>(
                  builder: (_) => MediaViewer(
                    uri: mediaUri(api, m['url']),
                    video: m['type'] == 'video',
                    label: m['alt'] ?? 'Media wisata',
                  ),
                ),
              ),
            ),
          ),
      ],
    );
  }
}

class MediaViewer extends StatefulWidget {
  const MediaViewer({
    required this.uri,
    required this.video,
    required this.label,
    super.key,
  });
  final Uri uri;
  final bool video;
  final String label;
  @override
  State<MediaViewer> createState() => _Viewer();
}

class _Viewer extends State<MediaViewer> {
  VideoPlayerController? player;
  bool failed = false;
  int attempt = 0;
  @override
  void initState() {
    super.initState();
    if (widget.video) load();
  }

  Future<void> load() async {
    await player?.dispose();
    if (!mounted) return;
    final c = widget.uri.scheme == 'file'
        ? VideoPlayerController.file(File.fromUri(widget.uri))
        : VideoPlayerController.networkUrl(widget.uri);
    player = c;
    try {
      await c.initialize();
    } catch (_) {
      failed = true;
    }
    if (mounted) setState(() {});
  }

  @override
  void dispose() {
    player?.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(title: Text(widget.label)),
    body: Center(
      child: !widget.video
          ? InteractiveViewer(
              child: Image.network(
                widget.uri.toString(),
                key: ValueKey(attempt),
                semanticLabel: widget.label,
                errorBuilder: (_, _, _) => MessagePanel(
                  'Foto gagal dimuat.',
                  onRetry: () => setState(() => attempt++),
                ),
              ),
            )
          : failed
          ? MessagePanel(
              'Video gagal dimuat.',
              onRetry: () {
                setState(() => failed = false);
                load();
              },
            )
          : player?.value.isInitialized != true
          ? const LoadingPanel()
          : Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                AspectRatio(
                  aspectRatio: player!.value.aspectRatio,
                  child: VideoPlayer(player!),
                ),
                VideoProgressIndicator(player!, allowScrubbing: true),
                IconButton(
                  tooltip: 'Putar atau jeda',
                  icon: Icon(
                    player!.value.isPlaying ? Icons.pause : Icons.play_arrow,
                  ),
                  onPressed: () async {
                    if (player!.value.isPlaying) {
                      await player!.pause();
                    } else {
                      await player!.play();
                    }
                    if (mounted) setState(() {});
                  },
                ),
              ],
            ),
    ),
  );
}

class MediaEditor extends ConsumerStatefulWidget {
  const MediaEditor({
    required this.target,
    required this.gallery,
    required this.save,
    super.key,
  });
  final String target;
  final List<Json> gallery;
  final Future<void> Function(List<Json>) save;
  @override
  ConsumerState<MediaEditor> createState() => _MediaEditor();
}

class _MediaEditor extends ConsumerState<MediaEditor> {
  late final List<Json> gallery = widget.gallery
      .map((m) => Json.of(m))
      .toList();
  CancelToken? cancel;
  double? progress;
  XFile? selected;
  int selectedBytes = 0;
  String? key;
  @override
  void dispose() {
    cancel?.cancel();
    super.dispose();
  }

  String uuid() {
    final r = Random.secure(), b = List.generate(16, (_) => r.nextInt(256));
    b[6] = (b[6] & 15) | 64;
    b[8] = (b[8] & 63) | 128;
    final h = b.map((i) => i.toRadixString(16).padLeft(2, '0')).join();
    return '${h.substring(0, 8)}-${h.substring(8, 12)}-${h.substring(12, 16)}-${h.substring(16, 20)}-${h.substring(20)}';
  }

  Future<void> upload() async {
    final f = selected;
    if (f == null) throw const TravelerError('Pilih media terlebih dahulu.');
    final format = f.name.split('.').last.toLowerCase(),
        size = await f.length();
    if (!['jpg', 'jpeg', 'png', 'webp', 'mp4'].contains(format) ||
        size > (format == 'mp4' ? 100 : 10) * 1048576) {
      throw const TravelerError('Ukuran atau format media tidak sesuai.');
    }
    if (!mounted) return;
    final api = ref.read(travelerApiProvider);
    setState(() => progress = 0);
    try {
      final m = (await api.request(
        widget.target,
        method: 'POST',
        body: {'format': format, 'bytes': size, 'request_id': key ??= uuid()},
      ))['data'];
      if (m['status'] == 'uploading') {
        cancel = CancelToken();
        await api.dio.post(
          'assets/${m['id']}/upload',
          data: FormData.fromMap({
            'file': MultipartFile.fromStream(
              () => f.openRead(),
              size,
              filename: f.name,
            ),
          }),
          cancelToken: cancel,
          options: Options(
            headers: {'Authorization': 'Bearer ${api.token}'},
            sendTimeout: const Duration(minutes: 3),
          ),
          onSendProgress: (sent, total) {
            if (mounted && total > 0) setState(() => progress = sent / total);
          },
        );
      }
      if (mounted) {
        ref.invalidate(businessData(widget.target));
        setState(() {
          selected = null;
          key = null;
        });
      }
    } on DioException catch (error) {
      if (error.response?.statusCode == 410) key = null;
      throw const TravelerError(
        'Unggah terputus atau sesi berakhir. Coba lagi.',
      );
    } on TravelerError catch (error) {
      if (error.status == 409 || error.status == 410) key = null;
      rethrow;
    } finally {
      if (mounted) setState(() => progress = null);
    }
  }

  @override
  Widget build(BuildContext context) {
    final api = ref.watch(travelerApiProvider);
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        const Text('Kelola galeri'),
        TravelerAction(
          label: selected?.name ?? 'Pilih foto atau video',
          submit: (_) async {
            if (progress != null) return;
            final f = await openFile(
              acceptedTypeGroups: [
                const XTypeGroup(
                  label: 'Foto atau video',
                  extensions: ['jpg', 'jpeg', 'png', 'webp', 'mp4'],
                  mimeTypes: [
                    'image/jpeg',
                    'image/png',
                    'image/webp',
                    'video/mp4',
                  ],
                  uniformTypeIdentifiers: [
                    'public.jpeg',
                    'public.png',
                    'org.webmproject.webp',
                    'public.mpeg-4',
                  ],
                ),
              ],
            );
            if (f != null && mounted) {
              final bytes = await f.length();
              if (!mounted) return;
              setState(() {
                selected = f;
                selectedBytes = bytes;
                key = null;
              });
            }
          },
        ),
        if (selected case final f?) ...[
          Text('${f.name} · $selectedBytes byte'),
          if (f.name.toLowerCase().endsWith('.mp4'))
            TextButton(
              onPressed: () => Navigator.of(context).push(
                MaterialPageRoute<void>(
                  builder: (_) => MediaViewer(
                    uri: Uri.file(f.path),
                    video: true,
                    label: 'Pratinjau video',
                  ),
                ),
              ),
              child: const Text('Pratinjau video'),
            )
          else
            Image.file(
              File(f.path),
              height: 120,
              cacheWidth: 400,
              fit: BoxFit.contain,
              errorBuilder: (_, _, _) =>
                  const Text('Pratinjau gambar tidak tersedia.'),
            ),
        ],
        TravelerAction(label: 'Unggah media', submit: (_) => upload()),
        if (progress != null) ...[
          LinearProgressIndicator(value: progress),
          TextButton(
            onPressed: () => cancel?.cancel(),
            child: const Text('Batalkan unggah'),
          ),
        ],
        OutlinedButton(
          onPressed: () => ref.invalidate(businessData(widget.target)),
          child: const Text('Perbarui status'),
        ),
        ref
            .watch(businessData(widget.target))
            .when(
              loading: () => const LoadingPanel(),
              error: (e, _) => MessagePanel(
                e.toString(),
                onRetry: () => ref.invalidate(businessData(widget.target)),
              ),
              data: (data) => Column(
                children: [
                  for (final m in records(data['data']))
                    ListTile(
                      title: Text('${m['format']} · ${m['status']}'),
                      subtitle: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(m['moderation_reason'] ?? m['error'] ?? ''),
                          TravelerAction(
                            label: 'Hapus aset',
                            submit: (_) async {
                              final ok = await showDialog<bool>(
                                context: context,
                                builder: (c) => AlertDialog(
                                  title: const Text('Hapus aset ini?'),
                                  actions: [
                                    TextButton(
                                      onPressed: () => Navigator.pop(c, false),
                                      child: const Text('Batal'),
                                    ),
                                    TextButton(
                                      onPressed: () => Navigator.pop(c, true),
                                      child: const Text('Hapus'),
                                    ),
                                  ],
                                ),
                              );
                              if (ok != true) return;
                              await api.request(
                                'assets/${m['id']}/remove',
                                method: 'POST',
                              );
                              ref.invalidate(businessData(widget.target));
                            },
                          ),
                        ],
                      ),
                      leading: m['status'] == 'ready'
                          ? Image.network(
                              mediaUri(
                                api,
                                'assets/${m['id']}/thumbnail',
                              ).toString(),
                              headers: {'Authorization': 'Bearer ${api.token}'},
                              width: 42,
                              errorBuilder: (_, _, _) =>
                                  const Icon(Icons.image),
                            )
                          : null,
                      trailing: m['status'] == 'ready'
                          ? IconButton(
                              tooltip: 'Tambahkan ke draf',
                              icon: const Icon(Icons.add),
                              onPressed: () {
                                if (!gallery.any((g) => g['id'] == m['id'])) {
                                  setState(() => gallery.add({'id': m['id']}));
                                }
                              },
                            )
                          : m['status'] == 'failed'
                          ? TravelerAction(
                              label: 'Proses ulang',
                              submit: (_) async {
                                await api.request(
                                  'assets/${m['id']}/retry',
                                  method: 'POST',
                                );
                                ref.invalidate(businessData(widget.target));
                              },
                            )
                          : null,
                    ),
                ],
              ),
            ),
        for (final (i, m) in gallery.indexed)
          Card(
            key: ValueKey(m['id']),
            child: Column(
              children: [
                for (final e in {
                  'caption': 'Keterangan',
                  'alt': 'Teks alternatif',
                }.entries)
                  TextFormField(
                    initialValue: m[e.key],
                    decoration: InputDecoration(labelText: e.value),
                    onChanged: (v) => m[e.key] = v,
                  ),
                Wrap(
                  children: [
                    if (i > 0)
                      IconButton(
                        tooltip: 'Naik',
                        icon: const Icon(Icons.arrow_upward),
                        onPressed: () => setState(
                          () => gallery.insert(i - 1, gallery.removeAt(i)),
                        ),
                      ),
                    TextButton(
                      onPressed: () => setState(() {
                        for (final item in gallery) {
                          item['cover'] = identical(item, m);
                        }
                      }),
                      child: Text(
                        m['cover'] == true
                            ? 'Sampul terpilih'
                            : 'Jadikan sampul',
                      ),
                    ),
                    TextButton(
                      onPressed: () => setState(() => gallery.removeAt(i)),
                      child: const Text('Lepas dari draf'),
                    ),
                  ],
                ),
              ],
            ),
          ),
        TravelerAction(
          label: 'Simpan susunan galeri',
          submit: (_) => widget.save(gallery),
        ),
      ],
    );
  }
}
