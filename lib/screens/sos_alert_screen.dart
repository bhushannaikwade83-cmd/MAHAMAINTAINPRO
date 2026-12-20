import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';
import '../services/sos_alert_service.dart';

/// Full-screen alert shown on a contact's phone when someone they know
/// presses SOS in the app. Shows who needs help and where they were when
/// they pressed SOS (a snapshot, not live tracking).
class SosAlertScreen extends StatefulWidget {
  final Map<String, String> alert;

  const SosAlertScreen({required this.alert, Key? key}) : super(key: key);

  @override
  State<SosAlertScreen> createState() => _SosAlertScreenState();
}

class _SosAlertScreenState extends State<SosAlertScreen> {
  final DateTime _receivedAt = DateTime.now();

  String get _name => widget.alert['user_name'] ?? 'Someone';
  String get _phone => widget.alert['user_phone'] ?? '';
  String get _mapsUrl => widget.alert['maps_url'] ?? '';
  String get _addressText => widget.alert['location'] ?? '';

  @override
  void dispose() {
    // Leaving this screen stops the ringing.
    SosAlertService.onAlertClosed();
    super.dispose();
  }

  Future<void> _openMaps() async {
    if (_mapsUrl.isEmpty) return;
    await launchUrl(Uri.parse(_mapsUrl), mode: LaunchMode.externalApplication);
  }

  Future<void> _call() async {
    if (_phone.isEmpty) return;
    await launchUrl(Uri(scheme: 'tel', path: _phone));
  }

  @override
  Widget build(BuildContext context) {
    final time = TimeOfDay.fromDateTime(_receivedAt).format(context);
    final hasLocation = _mapsUrl.isNotEmpty;

    return Scaffold(
      backgroundColor: const Color(0xFFB71C1C),
      body: SafeArea(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Column(
            children: [
              const SizedBox(height: 24),
              const Text('🚨', style: TextStyle(fontSize: 72)),
              const SizedBox(height: 12),
              const Text(
                'SOS ALERT',
                style: TextStyle(
                  color: Colors.white,
                  fontSize: 32,
                  fontWeight: FontWeight.w900,
                  letterSpacing: 2,
                ),
              ),
              const SizedBox(height: 16),
              Text(
                '$_name needs help',
                textAlign: TextAlign.center,
                style: const TextStyle(color: Colors.white, fontSize: 22, fontWeight: FontWeight.w700),
              ),
              if (_phone.isNotEmpty) ...[
                const SizedBox(height: 6),
                Text(
                  _phone,
                  style: const TextStyle(color: Colors.white70, fontSize: 16),
                ),
              ],
              const SizedBox(height: 24),
              Container(
                width: double.infinity,
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(16),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'Location when SOS was pressed',
                      style: TextStyle(fontSize: 13, color: Colors.grey.shade700, fontWeight: FontWeight.w600),
                    ),
                    const SizedBox(height: 6),
                    Text(
                      hasLocation
                          ? (_addressText.isNotEmpty && _addressText != 'Unknown location'
                              ? _addressText
                              : 'Pinned on the map')
                          : 'Location was not shared',
                      style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w700),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      'Received at $time. This is the location at the time of the SOS, not live tracking.',
                      style: TextStyle(fontSize: 12, color: Colors.grey.shade600),
                    ),
                    if (hasLocation) ...[
                      const SizedBox(height: 12),
                      SizedBox(
                        width: double.infinity,
                        child: OutlinedButton.icon(
                          onPressed: _openMaps,
                          icon: const Icon(Icons.map_outlined),
                          label: const Text('Open in Maps'),
                        ),
                      ),
                    ],
                  ],
                ),
              ),
              const Spacer(),
              if (_phone.isNotEmpty) ...[
                SizedBox(
                  width: double.infinity,
                  height: 52,
                  child: ElevatedButton.icon(
                    onPressed: _call,
                    style: ElevatedButton.styleFrom(
                      backgroundColor: Colors.white,
                      foregroundColor: const Color(0xFFB71C1C),
                    ),
                    icon: const Icon(Icons.call),
                    label: Text('Call $_name', style: const TextStyle(fontWeight: FontWeight.w700)),
                  ),
                ),
                const SizedBox(height: 12),
              ],
              SizedBox(
                width: double.infinity,
                height: 52,
                child: OutlinedButton(
                  onPressed: () => Navigator.of(context).maybePop(),
                  style: OutlinedButton.styleFrom(
                    foregroundColor: Colors.white,
                    side: const BorderSide(color: Colors.white, width: 2),
                  ),
                  child: const Text('Stop alarm', style: TextStyle(fontWeight: FontWeight.w700)),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
