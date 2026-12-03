<?php

namespace App\Http\Controllers;

use App\Models\User;
// use App\Models\Category;
// use App\Models\Dealer;
// use App\Models\Product;
// use App\Models\Inquiry;
// use App\Models\PhotoGallery;
use Illuminate\Http\Request;
use App\Models\PatientAppointment;
use App\Models\Labwork;
use App\Models\Clinic;
use App\Models\Patient;
use App\Models\Payment;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Auth;
use App\Models\Role;
// use App\Models\VideoGallery;
// use App\Models\ProductInquiry;

class HomeController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        $clinicId = auth()->user()->clinic_id;
        $year = now()->year;

        $todayAppointmentsCount = PatientAppointment::where('is_disrupted', 0)
            ->where('clinic_id', $clinicId)
            ->where(function ($query) {
                $query->where(function ($query) {
                    $query->whereNull('rescheduled_date')
                        ->where('appointment_date', today());
                })->orWhere('rescheduled_date', today());
            })
            ->count();

        $pendingCollectedCount = Labwork::where('clinic_id', $clinicId)
            ->whereNull('collection_date')
            ->count();

        $pendingReceivedCount = Labwork::where('clinic_id', $clinicId)
            ->whereNotNull('collection_date')
            ->whereNull('received_date')
            ->count();

        $patientCounts = Patient::where('clinic_id', $clinicId)
            ->whereYear('created_at', $year)
            ->selectRaw('MONTH(created_at) as month, COUNT(*) as total')
            ->groupBy(DB::raw('MONTH(created_at)'))
            ->pluck('total', 'month');

        $revenueTotals = Payment::where('clinic_id', $clinicId)
            ->whereYear('payment_date', $year)
            ->selectRaw('MONTH(payment_date) as month, SUM(amount) as total')
            ->groupBy(DB::raw('MONTH(payment_date)'))
            ->pluck('total', 'month')
            ->map(fn($total) => (float) $total);

        $monthlyPatients = collect(range(1, 12))
            ->map(fn($month) => $patientCounts->get($month, 0))
            ->values()
            ->all();
        $monthlyRevenue = collect(range(1, 12))
            ->map(fn($month) => $revenueTotals->get($month, 0))
            ->values()
            ->all();
        $todayAppointments = PatientAppointment::with(['patient', 'doctor'])
            ->where('is_disrupted', 0)
            ->where('clinic_id', $clinicId)
            ->where(function ($query) {
                $query->where(function ($query) {
                    $query->whereNull('rescheduled_date')
                        ->where('appointment_date', today());
                })->orWhere('rescheduled_date', today());
            })
            ->orderBy('appointment_time')
            ->get();
        $todayAppointmentRows = $todayAppointments->map(function ($appointment) {
            $effectiveDate = $appointment->rescheduled_date ?: $appointment->appointment_date;
            $effectiveTime = $appointment->rescheduled_time ?: $appointment->appointment_time;

            return [
                'patient_name' => optional($appointment->patient)->name,
                'doctor_name' => optional($appointment->doctor)->doctor_name,
                'mobile' => optional($appointment->patient)->mobile1,
                'appointment_date' => $effectiveDate ? date('d-m-Y', strtotime($effectiveDate)) : '-',
                'appointment_time' => $effectiveTime ? date('g:i A', strtotime($effectiveTime)) : '-',
                'appointment_confirm' => $appointment->status == 1 ? 'Yes' : 'No',
            ];
        });

        return view('home', compact(
            'todayAppointmentsCount',
            'pendingCollectedCount',
            'pendingReceivedCount',
            'monthlyPatients',
            'monthlyRevenue',
            'todayAppointmentRows'
        ));
    }

    public function getProfile()
    {
        $session = Auth::user()->id;
        // dd($session);
        $users = User::where('users.id', $session)
            ->first();
        // dd($users);

        return view('profile', compact('users'));
    }


    public function EditProfile()
    {
        $roles = Role::where('id', '!=', '1')->get();

        return view('Editprofile', compact('roles'));
    }

    public function updateProfile(Request $request)
    {
        $session = auth()->user()->id;
        $user = User::where(['status' => 1, 'id' => $session])->first();
        $request->validate([
            'email' => 'required|unique:users,email,' . $user->id . ',id',
        ]);

        try {
            DB::beginTransaction();

            #Update Profile Data
            User::whereId(auth()->user()->id)->update([
                'name' => $request->name,
                'email' => $request->email,
                'mobile_number' => $request->mobile_number,
                'updated_at' => date('Y-m-d H:i:s')
            ]);
            if ($user->role_id == 2) {
                Clinic::where('clinic_id', $user->clinic_id)->update([
                    'name' => $request->name,
                    'email' => $request->email,
                    'mobile_no' => $request->mobile_number,
                    'updated_at' => date('Y-m-d H:i:s')
                ]);
            }

            #Commit Transaction
            DB::commit();

            #Return To Profile page with success
            return back()->with('success', 'Profile Updated Successfully.');
        } catch (\Throwable $th) {
            DB::rollBack();
            return back()->with('error', $th->getMessage());
        }
    }

    public function changePassword(Request $request)
    {
        $session = Auth::user()->id;

        $user = User::where('id', '=', $session)->where(['status' => 1])->first();

        if (Hash::check($request->current_password, $user->password)) {
            $newpassword = $request->new_password;
            $confirmpassword = $request->new_confirm_password;

            if ($newpassword == $confirmpassword) {
                $Student = DB::table('users')
                    ->where(['status' => 1, 'id' => $session])
                    ->update([
                        'password' => Hash::make($confirmpassword),
                    ]);
                return back()->with('success', 'User Password Updated Successfully.');
            } else {
                return back()->with('error', 'password and confirm password does not match');
            }
        } else {
            return back()->with('error', 'Current Password does not match');
        }
    }
}
