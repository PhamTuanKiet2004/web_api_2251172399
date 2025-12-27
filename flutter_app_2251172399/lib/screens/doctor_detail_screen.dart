import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;
import '../api/api_service.dart';

class DoctorDetailScreen extends StatefulWidget {
  final Map<String, dynamic> doctor;

  const DoctorDetailScreen({super.key, required this.doctor});

  @override
  State<DoctorDetailScreen> createState() => _DoctorDetailScreenState();
}

class _DoctorDetailScreenState extends State<DoctorDetailScreen> {
  late Future<Map<String, dynamic>> _doctorFuture;

  @override
  void initState() {
    super.initState();
    _doctorFuture = _fetchDoctorDetails();
  }

  Future<Map<String, dynamic>> _fetchDoctorDetails() async {
    try {
      final response = await http.get(
        Uri.parse('${ApiService.baseUrl}/doctors/${widget.doctor['id']}'),
      );
      if (response.statusCode == 200) {
        return jsonDecode(response.body);
      }
    } catch (e) {
      debugPrint('Error fetching details: $e');
    }
    return widget.doctor; // Fallback
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: Text(widget.doctor['full_name'] ?? 'Doctor Details')),
      body: FutureBuilder<Map<String, dynamic>>(
        future: _doctorFuture,
        builder: (context, snapshot) {
          final doctor = snapshot.data ?? widget.doctor;
          
          return Padding(
            padding: const EdgeInsets.all(16.0),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                 Center(
                   child: CircleAvatar(
                     radius: 50,
                     child: Text(
                       (doctor['full_name'] ?? 'D')[0],
                       style: const TextStyle(fontSize: 40),
                     ),
                   ),
                 ),
                 const SizedBox(height: 20),
                 Text('${doctor['full_name'] ?? "N/A"}', style: Theme.of(context).textTheme.headlineSmall),
                 const SizedBox(height: 10),
                 Text('Specialization: ${doctor['specialization'] ?? "N/A"}'),
                 Text('Experience: ${doctor['experience'] ?? 0} years'),
                 Text('Fee: \$${doctor['consultation_fee'] ?? 0}'),
                 const SizedBox(height: 20),
                 const Text('Schedules:', style: TextStyle(fontWeight: FontWeight.bold)),
                 const SizedBox(height: 5),
                 Expanded(
                   child: (doctor['schedules'] as List<dynamic>? ?? []).isEmpty 
                   ? const Text('No schedules available')
                   : ListView.builder(
                       itemCount: (doctor['schedules'] as List<dynamic>).length,
                       itemBuilder: (context, index) {
                         final s = doctor['schedules'][index];
                         // Map day number 1-7 to Name if needed, or just show ID
                         return Card(
                           child: ListTile(
                             leading: const Icon(Icons.calendar_today),
                             title: Text('Day ${s['day_of_week']}'),
                             subtitle: Text('${s['start_time']} - ${s['end_time']}'),
                           ),
                         );
                       },
                     ),
                 ),
                 SizedBox(
                   width: double.infinity,
                   child: ElevatedButton(
                     onPressed: () {
                       showModalBottomSheet(
                         context: context,
                         isScrollControlled: true, // Allow full height for keyboard
                         builder: (context) => Padding(
                           padding: EdgeInsets.only(
                             bottom: MediaQuery.of(context).viewInsets.bottom,
                           ),
                           child: const _BookingBottomSheet(),
                         ),
                       );
                     },
                     child: const Text('Book Appointment'),
                   ),
                 ),
              ],
            ),
          );
        },
      ),
    );
  }
}

class _BookingBottomSheet extends StatefulWidget {
  const _BookingBottomSheet();

  @override
  State<_BookingBottomSheet> createState() => _BookingBottomSheetState();
}

class _BookingBottomSheetState extends State<_BookingBottomSheet> {
  final _formKey = GlobalKey<FormState>();
  final _dateController = TextEditingController();
  final _timeController = TextEditingController();

  void _submit() {
    if (_formKey.currentState!.validate()) {
      // Dummy success action
      Navigator.pop(context);
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Booking Confirmed (Dummy)')),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(16),
      child: Form(
        key: _formKey,
        autovalidateMode: AutovalidateMode.onUserInteraction, // Validate on type
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const Text('Book Appointment', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 18)),
            const SizedBox(height: 10),
            TextFormField(
              controller: _dateController,
              decoration: const InputDecoration(
                labelText: 'Date (YYYY-MM-DD)',
                border: OutlineInputBorder(),
              ),
              validator: (value) {
                if (value == null || value.isEmpty) return 'Please enter date';
                // Simple regex for YYYY-MM-DD
                if (!RegExp(r'^\d{4}-\d{2}-\d{2}$').hasMatch(value)) {
                  return 'Format must be YYYY-MM-DD';
                }
                return null;
              },
            ),
            const SizedBox(height: 10),
            TextFormField(
              controller: _timeController,
              decoration: const InputDecoration(
                labelText: 'Time (HH:MM)',
                border: OutlineInputBorder(),
              ),
              validator: (value) {
                if (value == null || value.isEmpty) return 'Please enter time';
                 // Simple regex for HH:MM
                if (!RegExp(r'^\d{2}:\d{2}$').hasMatch(value)) {
                  return 'Format must be HH:MM';
                }
                return null;
              },
            ),
            const SizedBox(height: 20),
            SizedBox(
              width: double.infinity,
              child: ElevatedButton(
                onPressed: _submit,
                child: const Text('Confirm Booking'),
              ),
            )
          ],
        ),
      ),
    );
  }
}
