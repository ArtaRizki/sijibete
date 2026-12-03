import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import '../../core/config/server_config.dart';
import '../../core/network/dio_client.dart';
import '../../core/theme/app_theme.dart';

class ServerSetupScreen extends ConsumerStatefulWidget {
  const ServerSetupScreen({super.key});

  @override
  ConsumerState<ServerSetupScreen> createState() => _ServerSetupScreenState();
}

class _ServerSetupScreenState extends ConsumerState<ServerSetupScreen> {
  late final TextEditingController _urlController;
  bool _testing = false;
  bool? _isConnected;
  String? _statusMessage;

  @override
  void initState() {
    super.initState();
    _urlController = TextEditingController(
      text: ref.read(serverHostUrlProvider),
    );
  }

  @override
  void dispose() {
    _urlController.dispose();
    super.dispose();
  }

  Future<void> _testAndSave() async {
    final normalized = ServerConfig.normalizeHostUrl(_urlController.text);
    _urlController.text = normalized;

    setState(() {
      _testing = true;
      _isConnected = null;
      _statusMessage = null;
    });

    try {
      final client = ref.read(dioClientProvider);
      final response = await client.get('/ping', overrideHostUrl: normalized);
      if (response['status'] == 'ok') {
        await ref.read(serverHostUrlProvider.notifier).updateHostUrl(normalized);
        client.setHostUrl(normalized);
        if (!mounted) return;
        setState(() {
          _isConnected = true;
          _statusMessage =
              'Ping OK! Terhubung ke ${response['app'] ?? 'CBT Sekolah'} ($normalized).';
        });
      } else {
        throw const ApiException('Server merespons tetapi status ping tidak valid.');
      }
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _isConnected = false;
        _statusMessage = e.toString();
      });
    } finally {
      if (mounted) {
        setState(() => _testing = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Pengaturan Server CBT'),
        leading: IconButton(
          icon: const Icon(Icons.arrow_back),
          onPressed: () => context.pop(),
        ),
      ),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(20),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Container(
              padding: const EdgeInsets.all(18),
              decoration: BoxDecoration(
                gradient: AppTheme.heroGradient,
                borderRadius: BorderRadius.circular(18),
              ),
              child: const Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    'Konfigurasi Server Lokal / LAN',
                    style: TextStyle(
                      color: Colors.white,
                      fontSize: 18,
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                  SizedBox(height: 6),
                  Text(
                    'Masukkan alamat IP Laptop/Server Laravel CBT Sekolah yang berada dalam satu jaringan Wi-Fi.',
                    style: TextStyle(color: Colors.white70, fontSize: 13),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 20),
            Card(
              child: Padding(
                padding: const EdgeInsets.all(18),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Text(
                      'Alamat Server Laravel',
                      style: TextStyle(
                        fontWeight: FontWeight.w700,
                        color: AppColors.navySidebar,
                      ),
                    ),
                    const SizedBox(height: 8),
                    TextField(
                      key: const Key('input-server-url'),
                      controller: _urlController,
                      keyboardType: TextInputType.url,
                      decoration: const InputDecoration(
                        hintText: 'http://192.168.1.10:8000',
                        prefixIcon: Icon(Icons.dns_outlined),
                      ),
                    ),
                    const SizedBox(height: 12),
                    const Text(
                      'Preset Cepat:',
                      style: TextStyle(
                        fontSize: 12,
                        fontWeight: FontWeight.w600,
                        color: AppColors.neutralMuted,
                      ),
                    ),
                    const SizedBox(height: 8),
                    Wrap(
                      spacing: 8,
                      runSpacing: 8,
                      children: [
                        ActionChip(
                          avatar: const Icon(Icons.phone_android, size: 16),
                          label: const Text('Android Emulator (10.0.2.2:8000)'),
                          onPressed: () {
                            _urlController.text = 'http://10.0.2.2:8000';
                          },
                        ),
                        ActionChip(
                          avatar: const Icon(Icons.computer, size: 16),
                          label: const Text('Localhost (127.0.0.1:8000)'),
                          onPressed: () {
                            _urlController.text = 'http://127.0.0.1:8000';
                          },
                        ),
                      ],
                    ),
                    const SizedBox(height: 18),
                    SizedBox(
                      width: double.infinity,
                      child: ElevatedButton.icon(
                        key: const Key('btn-test-connection'),
                        onPressed: _testing ? null : _testAndSave,
                        icon: _testing
                            ? const SizedBox(
                                width: 18,
                                height: 18,
                                child: CircularProgressIndicator(
                                  strokeWidth: 2,
                                  color: Colors.white,
                                ),
                              )
                            : const Icon(Icons.wifi_tethering),
                        label: Text(
                          _testing ? 'Menguji Koneksi...' : 'Tes Koneksi & Simpan',
                        ),
                      ),
                    ),
                    if (_statusMessage != null) ...[
                      const SizedBox(height: 16),
                      Container(
                        padding: const EdgeInsets.all(12),
                        decoration: BoxDecoration(
                          color: (_isConnected ?? false)
                              ? const Color(0xFFECFDF5)
                              : const Color(0xFFFEF2F2),
                          borderRadius: BorderRadius.circular(12),
                          border: Border.all(
                            color: (_isConnected ?? false)
                                ? AppColors.success
                                : AppColors.danger,
                          ),
                        ),
                        child: Row(
                          children: [
                            Icon(
                              (_isConnected ?? false)
                                  ? Icons.check_circle
                                  : Icons.error_outline,
                              color: (_isConnected ?? false)
                                  ? AppColors.success
                                  : AppColors.danger,
                            ),
                            const SizedBox(width: 10),
                            Expanded(
                              child: Text(
                                _statusMessage!,
                                style: TextStyle(
                                  fontSize: 13,
                                  fontWeight: FontWeight.w600,
                                  color: (_isConnected ?? false)
                                      ? const Color(0xFF065F46)
                                      : const Color(0xFF991B1B),
                                ),
                              ),
                            ),
                          ],
                        ),
                      ),
                    ],
                  ],
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}
