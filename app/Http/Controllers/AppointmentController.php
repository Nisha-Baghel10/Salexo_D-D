<?php

namespace App\Http\Controllers;

use App\Models\PatientAppointment;
use App\Models\Patient;
use App\Models\Doctor;
use App\Models\Treatment;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;

class AppointmentController extends Controller
{
    // List Appointments
    public function index($id = null)
    {
        $patient = Patient::findOrFail($id); // Fetch patient details
        $appointments = PatientAppointment::with(['patient', 'doctor'])
            ->where('patient_id', $id)
            ->where('clinic_id', auth()->user()->clinic_id)
            ->orderBy('created_at', 'desc') // Show latest added first
            ->paginate(config('app.per_page'));

        return view('patient_appointment.index', compact('appointments', 'id', 'patient'));
    }

    // Create Form
    public function create()
    {
        $patients = Patient::where('clinic_id', auth()->user()->clinic_id)->get();
        $doctors = Doctor::where('clinic_id', auth()->user()->clinic_id)->get();
        $Treatments = Treatment::where('clinic_id', auth()->user()->clinic_id)->get();

        return view('appointment.create', compact('patients', 'doctors', 'Treatments'));
    }

    public function getAppointments(Request $request)
    {
        $doctorId = $request->doctor_id;

        $query = PatientAppointment::with('patient', 'doctor');

        if ($doctorId) {
            $query->where('doctor_id', $doctorId);
        }
        $query->where('clinic_id', auth()->user()->clinic_id);


        // Filter: Today to +30 days
        $query->whereBetween('appointment_date', [
            now()->toDateString(),
            now()->addDays(30)->toDateString()
        ]);

        $appointments = $query->get();


        return response()->json($appointments->map(function ($appointment) {
            $timeString = $appointment->appointment_time; // "9:00 AM"
            try {
                $time = Carbon::createFromFormat('g:i A', $timeString);
            } catch (\Exception $e) {
                $time = null;
            }

            $formattedTime = $time ? $time->format('h:i A') : $timeString;
            //dd($doctorColors[$appointment->doctor_id]);
            return [
                'title' => $appointment->patient->name . ' with Dr. ' . $appointment->doctor->doctor_name . ' at ' . $formattedTime,
                'start' => Carbon::parse($appointment->appointment_date . ' ' . $appointment->appointment_time)->format('Y-m-d\TH:i:s'),
                'color' => $appointment->doctor->color ?? '#6c757d', // default gray

            ];
        }));
    }

    public function search(Request $request)
    {
        $term = $request->input('term');

        $patients = Patient::where('name', 'like', '%' . $term . '%')
            ->orWhere('mobile1', 'like', '%' . $term . '%')
            ->limit(10)
            ->get();

        $results = $patients->map(function ($patient) {
            return [
                'id' => $patient->id,
                'label' => $patient->name,
                'value' => $patient->name
            ];
        });
        return response()->json($results);
    }

    // Store
    // public function appointmentsstore(Request $request)
    // {
    //     $request->validate([
    //         'patient_id' => 'required|exists:patients,id',
    //         'doctor_id' => 'required|exists:doctors,id',
    //         'appointment_date' => 'required|date|after_or_equal:today',
    //         'appointment_time' => 'required',
    //     ]);

    //     $data = array(
    //         'patient_id' => $request->patient_id,
    //         'doctor_id' => $request->doctor_id,
    //         'treatment_id' => $request->treatment_id,
    //         'appointment_date' => $request->appointment_date,
    //         'appointment_time' => $request->appointment_time,
    //         'mobile_no' => $request->contact_no ?? 0,
    //         'email' => $request->email,
    //         'duration' => $request->duration,
    //         'clinic_id' => auth()->user()->clinic_id,
    //     );

    //     PatientAppointment::create($data);

    //     return redirect()->back();
    // }

    public function appointmentsstore(Request $request)
    {
        $request->validate([
            'patient_id' => 'required|exists:patients,id',
            'doctor_id' => 'required|exists:doctors,id',
            'appointment_date' => 'required|date|after_or_equal:today',
            'appointment_time' => 'required',
        ]);

        $data = array(
            'patient_id' => $request->patient_id,
            'doctor_id' => $request->doctor_id,
            'treatment_id' => $request->treatment_id,
            'appointment_date' => $request->appointment_date,
            'appointment_time' => $request->appointment_time,
            'mobile_no' => $request->contact_no ?? 0,
            'email' => $request->email,
            'duration' => $request->duration,
            'clinic_id' => auth()->user()->clinic_id,
        );

        // Store Appointment
        $appointment = PatientAppointment::create($data);

        // Get patient details
        $appointment->load(['patient', 'doctor', 'clinic']);

        $patient = $appointment->patient;

        $clinicName = $appointment->clinic->name ?? 'Dental Clinic';
        $clinicMobile = $appointment->clinic->mobile_no ?? '';

        // WhatsApp API credentials
        $whatsappToken = config('services.whatsapp.token');
        $phoneNumberId = '658603253999245';
        $apiVersion = config('services.whatsapp.api_version');

        if ($patient && $patient->mobile1) {

            // WhatsApp message data
            $patientName = $patient->name;

            $appointmentDate = \Carbon\Carbon::parse(
                $appointment->appointment_date
            )->format('d-m-Y');

            $appointmentTime = \Carbon\Carbon::parse(
                $appointment->appointment_time
            )->format('h:i A');

            $recipient = preg_replace('/\D/', '', $patient->mobile1);

            if (strlen($recipient) === 10) {
                $recipient = '91' . $recipient;
            }

            try {

                $response = Http::withToken($whatsappToken)
                    ->timeout(15)
                    ->post(
                        "https://graph.facebook.com/{$apiVersion}/{$phoneNumberId}/messages",
                        [
                            "messaging_product" => "whatsapp",
                            "to" => $recipient,
                            "type" => "template",
                            "template" => [
                                "name" => "appointment_reminder_for_patient1",
                                "language" => [
                                    "code" => "en_US"
                                ],
                                "components" => [
                                    [
                                        "type" => "header",
                                        "parameters" => [
                                            [
                                                "type" => "text",
                                                "text" => (string) $patientName
                                            ]
                                        ]
                                    ],
                                    [
                                        "type" => "body",
                                        "parameters" => [
                                            ["type" => "text", "text" => (string) $patientName],
                                            ["type" => "text", "text" => (string) $clinicName],
                                            ["type" => "text", "text" => (string) $appointmentDate],
                                            ["type" => "text", "text" => (string) $appointmentTime],
                                            ["type" => "text", "text" => (string) $clinicMobile],
                                            ["type" => "text", "text" => (string) $clinicName],
                                        ]
                                    ]
                                ]
                            ]
                        ]
                    );

                if ($response->successful()) {

                    Log::info('Appointment WhatsApp Accepted', [
                        'appointment_id' => $appointment->id,
                        'message_id' => $response->json('messages.0.id')
                    ]);
                } else {

                    Log::error('Appointment WhatsApp Error', [
                        'appointment_id' => $appointment->id,
                        'response' => $response->json()
                    ]);
                }
            } catch (\Exception $e) {

                Log::error('Appointment WhatsApp Exception', [
                    'appointment_id' => $appointment->id,
                    'error' => $e->getMessage()
                ]);
            }
        }

        return redirect()->back()
            ->with('success', 'Appointment added successfully.');
    }

    // Today's Appointments
    public function todayAppointments()
    {
        $appointments = PatientAppointment::with(['patient', 'doctor'])
            ->where('is_disrupted', 0) // Ignore disrupted appointments
            ->where('clinic_id', auth()->user()->clinic_id)
            ->where(function ($query) {
                $query->whereNull('rescheduled_date')
                    ->where('appointment_date', today())
                    ->orWhere('rescheduled_date', today());
            })
            ->orderBy('created_at', 'desc')
            ->paginate(config('app.per_page'));

        return view('patient_appointment.today', compact('appointments'));
    }


    // Reschedule Appointment
    public function reschedule(Request $request, PatientAppointment $appointment)
    {
        $request->validate([
            'rescheduled_date' => 'required|date|after_or_equal:today',
            'rescheduled_time' => 'required',
        ]);

        // Prevent duplicate rescheduling with same date & time
        if (
            $appointment->appointment_date == $request->rescheduled_date &&
            $appointment->appointment_time == $request->rescheduled_time
        ) {
            return redirect()->back()->with('error', 'New appointment date & time must be different.');
        }

        // Mark old appointment as disrupted
        $appointment->update(['is_disrupted' => 1]);

        // Create a new entry with updated details
        PatientAppointment::create([
            'patient_id' => $appointment->patient_id,
            'doctor_id' => $appointment->doctor_id,
            'appointment_date' => $request->rescheduled_date,
            'appointment_time' => $request->rescheduled_time,
            'clinic_id' => auth()->user()->clinic_id,
            'status' => 0, // Mark as unconfirmed
            'is_disrupted' => 0 // Ensure new entry is valid
        ]);

        return redirect()->route('patient_appointment.today')
            ->with('success', 'Appointment rescheduled successfully.');
    }


    public function confirm(PatientAppointment $appointment)
    {
        if ($appointment->status == 1) {
            return redirect()->route('patient_appointment.today')->with('error', 'Appointment is already confirmed.');
        }
        $appointment->update(['status' => 1]);
        return redirect()->route('patient_appointment.today')->with('success', 'Appointment confirmed successfully.');
    }
}
