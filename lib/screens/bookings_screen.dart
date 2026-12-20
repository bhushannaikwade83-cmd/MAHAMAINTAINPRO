import 'dart:async';
import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;
import 'package:shared_preferences/shared_preferences.dart';
import 'package:url_launcher/url_launcher.dart';
import '../config/app_theme.dart';
import 'search_list_screen.dart';

const String _apiBase = 'https://digitrixmedia.com/mahamaintainpro/api';

/// Label and colour for each server-side order_status.
class _OrderStatusInfo {
  final String label;
  final Color color;
  const _OrderStatusInfo(this.label, this.color);
}

_OrderStatusInfo _statusInfo(String? status) {
  switch (status) {
    case 'accepted':
      return const _OrderStatusInfo('Vendor Assigned', Colors.orange);
    case 'technician_on_the_way':
      return const _OrderStatusInfo('On the Way', Colors.purple);
    case 'service_started':
      return const _OrderStatusInfo('In Progress', Colors.teal);
    case 'service_completed':
      return const _OrderStatusInfo('Completed', Colors.green);
    case 'cancelled':
      return const _OrderStatusInfo('Cancelled', Colors.red);
    default:
      return const _OrderStatusInfo('Finding Vendor', Colors.blue);
  }
}

class BookingsScreen extends StatefulWidget {
  const BookingsScreen({Key? key}) : super(key: key);

  @override
  State<BookingsScreen> createState() => _BookingsScreenState();
}

class _BookingsScreenState extends State<BookingsScreen> {
  List<Map<String, dynamic>> _bookings = [];
  bool _loading = true;
  String? _error;
  Timer? _refreshTimer;
  // Only set when the logged-in user is a society member; the header is hidden otherwise.
  String? _societyName;
  String? _societyCity;

  @override
  void initState() {
    super.initState();
    _load();
    _loadSociety();
    // Re-fetch so a vendor accepting, starting or completing the order shows
    // up while this screen is open.
    _refreshTimer = Timer.periodic(const Duration(seconds: 15), (_) {
      if (mounted) _load();
    });
  }

  // Real orders from the server (get-my-orders.php). Needs the login token;
  // the server picks the phone number from the session.
  Future<void> _load() async {
    try {
      final prefs = await SharedPreferences.getInstance();
      final token = prefs.getString('authToken');
      if (token == null) {
        if (!mounted) return;
        setState(() {
          _loading = false;
          _error = 'Log in again to see your bookings';
        });
        return;
      }

      final response = await http
          .get(Uri.parse('$_apiBase/get-my-orders.php'), headers: {'Authorization': 'Bearer $token'})
          .timeout(const Duration(seconds: 15));
      if (!mounted) return;

      final data = jsonDecode(response.body);
      if (response.statusCode != 200 || data['success'] != true) {
        setState(() {
          _loading = false;
          _error = response.statusCode == 401 ? 'Log in again to see your bookings' : 'Could not load your bookings';
        });
        return;
      }

      setState(() {
        _bookings = List<Map<String, dynamic>>.from(data['orders'] ?? []);
        _loading = false;
        _error = null;
      });
    } catch (e) {
      if (!mounted) return;
      // Keep showing the last list if a periodic refresh fails
      setState(() {
        _loading = false;
        if (_bookings.isEmpty) _error = 'Could not load your bookings';
      });
    }
  }

  // Looks up the logged-in user's society so the header shows the real one.
  Future<void> _loadSociety() async {
    try {
      final prefs = await SharedPreferences.getInstance();
      final userId = prefs.getInt('userId');
      if (userId == null || userId <= 0) return;

      final membershipResponse = await http
          .get(Uri.parse('https://digitrixmedia.com/mahamaintainpro/api/check-society-member.php?user_id=$userId'))
          .timeout(const Duration(seconds: 20));
      if (!mounted || membershipResponse.statusCode != 200) return;
      final membership = jsonDecode(membershipResponse.body);
      final member = membership['member'];
      if (membership['success'] != true || membership['exists'] != true || member == null) return;

      final societyResponse = await http
          .get(Uri.parse('https://digitrixmedia.com/mahamaintainpro/api/get-society-details.php?id=${member['society_id']}'))
          .timeout(const Duration(seconds: 20));
      if (!mounted || societyResponse.statusCode != 200) return;
      final society = jsonDecode(societyResponse.body)['society'];
      if (society == null) return;

      setState(() {
        _societyName = society['name']?.toString();
        _societyCity = society['city']?.toString();
      });
    } catch (e) {
      // Header stays hidden if the lookup fails
    }
  }

  @override
  void dispose() {
    _refreshTimer?.cancel();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final screenWidth = MediaQuery.of(context).size.width;
    final isSmall = screenWidth < 380;

    return Scaffold(
      backgroundColor: Colors.white,
      body: SingleChildScrollView(
        child: Column(
          children: [
            // Orange Header
            Container(
              decoration: BoxDecoration(
                gradient: LinearGradient(
                  begin: Alignment.topCenter,
                  end: Alignment.bottomCenter,
                  colors: [AppTheme.saffron, AppTheme.saffronDark],
                ),
              ),
              padding: EdgeInsets.only(
                top: MediaQuery.of(context).padding.top + 12,
                left: 16,
                right: 16,
                bottom: 20,
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  // Top bar
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                        decoration: BoxDecoration(
                          color: Colors.white.withOpacity(0.2),
                          borderRadius: BorderRadius.circular(12),
                          border: Border.all(color: Colors.white.withOpacity(0.3)),
                        ),
                        child: Row(
                          children: [
                            Text('👤', style: TextStyle(fontSize: 18)),
                            const SizedBox(width: 8),
                            Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  'YOUR SERVICES',
                                  style: TextStyle(
                                    fontSize: 10,
                                    color: Colors.white,
                                    fontWeight: FontWeight.bold,
                                  ),
                                ),
                                Text(
                                  'Personal Services',
                                  style: TextStyle(
                                    fontSize: 12,
                                    color: Colors.white,
                                    fontWeight: FontWeight.bold,
                                  ),
                                ),
                              ],
                            ),
                          ],
                        ),
                      ),
                      Row(
                        children: [
                          Container(
                            padding: const EdgeInsets.all(8),
                            decoration: BoxDecoration(
                              color: Colors.white.withOpacity(0.2),
                              borderRadius: BorderRadius.circular(10),
                            ),
                            child: Text('🔔', style: TextStyle(fontSize: 20)),
                          ),
                          const SizedBox(width: 8),
                          Container(
                            padding: const EdgeInsets.all(8),
                            decoration: BoxDecoration(
                              color: Colors.white.withOpacity(0.2),
                              borderRadius: BorderRadius.circular(10),
                            ),
                            child: Text('🌙', style: TextStyle(fontSize: 20)),
                          ),
                        ],
                      ),
                    ],
                  ),
                  const SizedBox(height: 16),
                  // Society Name
                  if (_societyName != null) ...[
                  Text(
                    _societyName!,
                    style: TextStyle(
                      fontSize: isSmall ? 22 : 28,
                      fontWeight: FontWeight.bold,
                      color: Colors.white,
                      letterSpacing: -0.5,
                    ),
                  ),
                  const SizedBox(height: 4),
                  if (_societyCity != null) Row(
                    children: [
                      Text(
                        _societyCity!,
                        style: TextStyle(
                          fontSize: isSmall ? 13 : 15,
                          color: Colors.white,
                          fontWeight: FontWeight.w500,
                        ),
                      ),
                      const SizedBox(width: 4),
                      Icon(Icons.expand_more, size: 18, color: Colors.white),
                    ],
                  ),
                  const SizedBox(height: 16),
                  ],
                  // Search Bar
                  TextField(
                    readOnly: true,
                    onTap: () {
                      Navigator.push(
                        context,
                        MaterialPageRoute(builder: (context) => const SearchListScreen()),
                      );
                    },
                    decoration: InputDecoration(
                      hintText: 'Search services, society',
                      hintStyle: TextStyle(color: Colors.grey.shade400),
                      prefixIcon: Icon(Icons.search, color: Colors.grey.shade400),
                      border: OutlineInputBorder(
                        borderRadius: BorderRadius.circular(24),
                        borderSide: BorderSide.none,
                      ),
                      filled: true,
                      fillColor: Colors.white,
                      contentPadding: const EdgeInsets.symmetric(vertical: 12),
                    ),
                  ),
                ],
              ),
            ),

            // My Bookings Header
            Container(
              width: double.infinity,
              padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
              decoration: BoxDecoration(
                color: AppTheme.saffron,
              ),
              child: Row(
                children: [
                  Text(
                    '📋',
                    style: TextStyle(fontSize: 20),
                  ),
                  const SizedBox(width: 8),
                  Text(
                    'My Bookings',
                    style: TextStyle(
                      fontSize: 18,
                      fontWeight: FontWeight.bold,
                      color: Colors.white,
                    ),
                  ),
                ],
              ),
            ),

            // Bookings List
            Padding(
              padding: const EdgeInsets.all(16),
              child: _loading
                  ? const Padding(
                      padding: EdgeInsets.symmetric(vertical: 40),
                      child: Center(child: CircularProgressIndicator()),
                    )
                  : _bookings.isEmpty && _error != null
                  ? Padding(
                      padding: const EdgeInsets.symmetric(vertical: 40),
                      child: Column(
                        children: [
                          Text(_error!, style: TextStyle(color: Colors.grey.shade600, fontSize: 15)),
                          const SizedBox(height: 12),
                          TextButton(onPressed: _load, child: const Text('Retry')),
                        ],
                      ),
                    )
                  : _bookings.isEmpty
                  ? Padding(
                      padding: const EdgeInsets.symmetric(vertical: 40),
                      child: Column(
                        children: [
                          Icon(Icons.assignment_outlined, size: 48, color: Colors.grey.shade400),
                          const SizedBox(height: 16),
                          Text('No bookings yet', style: TextStyle(color: Colors.grey.shade600, fontSize: 15)),
                          const SizedBox(height: 4),
                          Text(
                            'Book a service and it will show up here',
                            style: TextStyle(color: Colors.grey.shade500, fontSize: 12),
                          ),
                        ],
                      ),
                    )
                  : Column(
                      children: [
                        for (final booking in _bookings) ...[
                          _buildBookingCard(booking),
                          const SizedBox(height: 16),
                        ],
                      ],
                    ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildBookingCard(Map<String, dynamic> booking) {
    final statusInfo = _statusInfo(booking['order_status'] as String?);
    final services = (booking['services'] as String?) ?? '';
    final vendorName = booking['vendor_name'] as String?;
    final vendorPhone = booking['vendor_phone'] as String?;
    final otp = booking['completion_otp'] as String?;
    final address = (booking['address'] as String?) ?? '';
    final total = (booking['total_amount'] as num?) ?? 0;

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: Colors.grey.shade200),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withOpacity(0.05),
            blurRadius: 8,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Expanded(
                child: Text(
                  services.isNotEmpty ? services : 'Service',
                  style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold, color: Colors.black),
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                ),
              ),
              const SizedBox(width: 8),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                decoration: BoxDecoration(
                  color: statusInfo.color,
                  borderRadius: BorderRadius.circular(4),
                ),
                child: Text(
                  statusInfo.label,
                  style: const TextStyle(fontSize: 10, fontWeight: FontWeight.bold, color: Colors.white),
                ),
              ),
            ],
          ),
          const SizedBox(height: 4),
          Text('Order ${booking['order_id'] ?? ''}', style: TextStyle(fontSize: 12, color: Colors.grey.shade600)),
          const SizedBox(height: 8),
          Text(
            'Provider: ${vendorName ?? 'Finding a vendor...'}',
            style: TextStyle(fontSize: 13, color: Colors.grey.shade700),
          ),
          if (address.isNotEmpty) ...[
            const SizedBox(height: 4),
            Text('📍 $address', style: TextStyle(fontSize: 12, color: Colors.grey.shade600), maxLines: 1, overflow: TextOverflow.ellipsis),
          ],
          // Completion OTP: shown once a vendor accepts. The resident gives it
          // to the vendor only after the work is done.
          if (otp != null && otp.isNotEmpty) ...[
            const SizedBox(height: 12),
            Container(
              width: double.infinity,
              padding: const EdgeInsets.all(12),
              decoration: BoxDecoration(
                color: AppTheme.saffron.withOpacity(0.08),
                borderRadius: BorderRadius.circular(8),
                border: Border.all(color: AppTheme.saffron.withOpacity(0.4)),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text('Completion OTP', style: TextStyle(fontSize: 12, color: Colors.grey.shade700, fontWeight: FontWeight.w600)),
                  const SizedBox(height: 4),
                  Text(
                    otp,
                    style: const TextStyle(fontSize: 26, fontWeight: FontWeight.bold, letterSpacing: 6, color: Colors.black),
                  ),
                  const SizedBox(height: 4),
                  Text(
                    'Share this with the vendor only after the work is complete.',
                    style: TextStyle(fontSize: 11, color: Colors.grey.shade600),
                  ),
                ],
              ),
            ),
          ],
          const SizedBox(height: 14),
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Text(
                '₹${total % 1 == 0 ? total.toInt() : total}',
                style: const TextStyle(fontSize: 16, fontWeight: FontWeight.bold, color: Colors.black),
              ),
              if (vendorPhone != null && vendorPhone.isNotEmpty && booking['order_status'] != 'service_completed')
                TextButton.icon(
                  onPressed: () => launchUrl(Uri.parse('tel:$vendorPhone')),
                  icon: Icon(Icons.call, size: 18, color: AppTheme.saffron),
                  label: Text('Call vendor', style: TextStyle(color: AppTheme.saffron, fontWeight: FontWeight.bold)),
                ),
            ],
          ),
        ],
      ),
    );
  }
}
