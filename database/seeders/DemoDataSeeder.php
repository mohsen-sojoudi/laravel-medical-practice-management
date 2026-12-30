<?php

namespace Database\Seeders;

use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Rebuilds demo/business data while preserving every user account,
 * role, permission and Sanctum token. Run only on a development database.
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $this->clearDemoTables();
            $now = now();

            // Keep the existing administrator account and all users untouched.
            $adminId = DB::table('users')->whereNull('deleted_at')->orderBy('id')->value('id');

            if (Schema::hasTable('practice_profiles') && DB::table('practice_profiles')->count() === 0) {
                DB::table('practice_profiles')->insert([
                    'name' => 'مطب نمونه مدی‌دسک', 'legal_name' => 'مطب نمونه مدی‌دسک',
                    'phone' => '02100000000', 'email' => 'demo@medidesk.local',
                    'address' => 'تهران، خیابان نمونه، پلاک ۱۰', 'city' => 'تهران',
                    'country_code' => 'IR', 'timezone' => 'Asia/Tehran', 'default_locale' => 'fa',
                    'currency' => 'IRR', 'created_at' => $now, 'updated_at' => $now,
                ]);
            }

            $this->seedSettings($now);
            $roomIds = $this->seedRooms($now);
            $specialtyIds = $this->seedSpecialties($now);
            $doctorIds = $this->seedDoctors($specialtyIds, $now);
            $serviceIds = $this->seedServices($now);
            $this->seedDoctorServices($doctorIds, $serviceIds, $now);
            $patientIds = $this->seedPatients($now);
            $this->seedPatientContacts($patientIds, $now);
            $this->seedSchedules($doctorIds, $now);
            $this->seedDrugs($now);
            $this->seedClinicalAndBilling($patientIds, $doctorIds, $roomIds, $serviceIds, $adminId, $now);
            $this->seedCounters($now);
        });
    }

    private function clearDemoTables(): void
    {
        // Child-to-parent order. Users, roles, permissions and tokens are intentionally preserved.
        $tables = [
            'payments', 'invoice_items', 'invoices', 'prescription_items', 'prescriptions',
            'clinical_vital_signs', 'clinical_diagnoses', 'clinical_notes', 'clinical_encounters',
            'appointments', 'patient_emergency_contacts', 'patient_contacts', 'patients',
            'service_price_histories', 'doctor_services', 'doctor_specialties',
            'doctor_schedule_exceptions', 'doctor_working_hours', 'doctors', 'specialties',
            'services', 'rooms', 'drugs', 'audit_logs',
        ];
        foreach ($tables as $table) {
            if (Schema::hasTable($table)) DB::table($table)->delete();
        }
        if (Schema::hasTable('practice_profiles')) DB::table('practice_profiles')->delete();
        if (Schema::hasTable('practice_settings')) DB::table('practice_settings')->delete();
        if (Schema::hasTable('practice_counters')) DB::table('practice_counters')->delete();
    }

    private function seedSettings($now): void
    {
        if (!Schema::hasTable('practice_settings')) return;
        foreach ([
            ['general', 'appointment_duration', 20], ['general', 'currency', 'IRR'],
            ['general', 'locale', 'fa'], ['general', 'timezone', 'Asia/Tehran'],
            ['notifications', 'appointment_reminders', true],
        ] as [$group, $key, $value]) {
            DB::table('practice_settings')->insert(['group'=>$group,'key'=>$key,'value'=>json_encode($value),'created_at'=>$now,'updated_at'=>$now]);
        }
    }

    private function seedRooms($now): array
    {
        $ids=[];
        foreach ([['اتاق معاینه ۱','ROOM-01'],['اتاق معاینه ۲','ROOM-02'],['اتاق مشاوره','ROOM-03'],['اتاق اقدامات','ROOM-04']] as [$name,$code]) {
            $ids[] = DB::table('rooms')->insertGetId(['name'=>$name,'code'=>$code,'description'=>'فضای نمونه برای نمایش و تست رابط کاربری','status'=>'active','created_at'=>$now,'updated_at'=>$now]);
        }
        return $ids;
    }

    private function seedSpecialties($now): array
    {
        $ids=[];
        foreach ([['پزشکی عمومی','GP'],['داخلی','IM'],['قلب و عروق','CARD'],['پوست و مو','DERM']] as [$name,$code]) {
            $ids[] = DB::table('specialties')->insertGetId(['name'=>$name,'code'=>$code,'description'=>'تخصص نمونه','is_active'=>true,'created_at'=>$now,'updated_at'=>$now]);
        }
        return $ids;
    }

    private function seedDoctors(array $specialtyIds, $now): array
    {
        $ids=[];
        $names=[['دکتر','آرمان','دادگر'],['دکتر','سارا','نیک‌پی'],['دکتر','کیان','راد']];
        foreach ($names as $i=>$n) {
            $id=DB::table('doctors')->insertGetId(['uuid'=>(string)Str::uuid(),'user_id'=>null,'professional_title'=>$n[0],'medical_license_number'=>'DEMO-LIC-'.($i+101),'bio'=>'پروفایل پزشک نمایشی برای تست صفحات و گردش کار مطب','status'=>'active','created_at'=>$now,'updated_at'=>$now]);
            $ids[]=$id;
            DB::table('doctor_specialties')->insert(['doctor_id'=>$id,'specialty_id'=>$specialtyIds[$i],'is_primary'=>true,'created_at'=>$now,'updated_at'=>$now]);
        }
        return $ids;
    }

    private function seedServices($now): array
    {
        $rows=[['ویزیت عمومی','SRV-GEN',20,850000],['ویزیت تخصصی','SRV-SPEC',30,1200000],['مشاوره پیگیری','SRV-FUP',15,450000],['نوار قلب','SRV-ECG',15,600000],['کنترل فشار خون','SRV-BP',10,250000],['مشاوره تغذیه','SRV-NUT',30,900000],['معاینه پوست','SRV-DERM',25,1100000],['گواهی پزشکی','SRV-CERT',10,350000]];
        $ids=[];
        foreach($rows as [$name,$code,$duration,$price]) $ids[]=DB::table('services')->insertGetId(['name'=>$name,'code'=>$code,'description'=>'خدمت نمایشی','default_duration'=>$duration,'default_price'=>$price,'currency'=>'IRR','status'=>'active','created_at'=>$now,'updated_at'=>$now]);
        return $ids;
    }

    private function seedDoctorServices(array $doctors,array $services,$now): void
    {
        foreach($doctors as $i=>$doctor) foreach($services as $j=>$service) {
            if (($j+$i)%3===0 || $i===0) DB::table('doctor_services')->insert(['doctor_id'=>$doctor,'service_id'=>$service,'price'=>null,'duration'=>null,'is_active'=>true,'created_at'=>$now,'updated_at'=>$now]);
        }
    }

    private function seedPatients($now): array
    {
        $first=['آراد','آوا','پارسا','رها','مانی','نیلوفر','بردیا','هستی','سامان','ترانه','امیرعلی','الناز','کیان','مهسا','سینا','یگانه','اشکان','باران','پویا','نگار','مهراد','سحر','عرفان','لیلا','طاها','مریم','نوید','ستایش','امیر','پرنیا'];
        $last=['محمدی','احمدی','رضایی','کریمی','موسوی','جعفری','حسینی','مرادی','صادقی','نوری'];
        $ids=[];
        for($i=0;$i<30;$i++) {
            $id=DB::table('patients')->insertGetId(['uuid'=>(string)Str::uuid(),'medical_record_number'=>sprintf('DEMO-%05d',$i+1),'first_name'=>$first[$i%count($first)],'last_name'=>$last[$i%count($last)],'date_of_birth'=>Carbon::today()->subYears(20+($i%48))->subDays(($i*17)%350)->toDateString(),'sex'=>$i%2?'female':'male','phone'=>sprintf('0900000%04d',$i+1),'email'=>sprintf('patient%02d@example.test',$i+1),'city'=>'تهران','country_code'=>'IR','notes'=>'اطلاعات ساختگی برای نمایش رابط کاربری؛ فاقد ارزش پزشکی.','status'=>$i%13===0?'inactive':'active','created_at'=>$now,'updated_at'=>$now]);
            $ids[]=$id;
        }
        return $ids;
    }

    private function seedPatientContacts(array $patients,$now): void
    {
        foreach($patients as $i=>$id) {
            DB::table('patient_contacts')->insert(['patient_id'=>$id,'type'=>'phone','label'=>'موبایل','value'=>sprintf('0900000%04d',$i+1),'is_primary'=>true,'is_verified'=>false,'created_at'=>$now,'updated_at'=>$now]);
            if($i%2===0) DB::table('patient_emergency_contacts')->insert(['patient_id'=>$id,'first_name'=>'تماس','last_name'=>'اضطراری','relationship'=>'خانواده','phone'=>sprintf('0910000%04d',$i+1),'is_primary'=>true,'created_at'=>$now,'updated_at'=>$now]);
        }
    }

    private function seedSchedules(array $doctors,$now): void
    {
        foreach($doctors as $doctor) for($day=0;$day<=6;$day++) if($day!==5) DB::table('doctor_working_hours')->insert(['doctor_id'=>$doctor,'day_of_week'=>$day,'starts_at'=>'09:00:00','ends_at'=>'14:00:00','created_at'=>$now,'updated_at'=>$now]);
    }

    private function seedDrugs($now): array
    {
        $items=[['استامینوفن','Acetaminophen','500 mg','قرص'],['ایبوپروفن','Ibuprofen','400 mg','قرص'],['آموکسی‌سیلین','Amoxicillin','500 mg','کپسول'],['لوراتادین','Loratadine','10 mg','قرص'],['امپرازول','Omeprazole','20 mg','کپسول'],['متفورمین','Metformin','500 mg','قرص'],['آملودیپین','Amlodipine','5 mg','قرص'],['آتورواستاتین','Atorvastatin','20 mg','قرص'],['ویتامین D3','Cholecalciferol','1000 IU','قرص'],['سیتریزین','Cetirizine','10 mg','قرص']];
        $ids=[]; foreach($items as [$brand,$generic,$strength,$form]) $ids[]=DB::table('drugs')->insertGetId(['uuid'=>(string)Str::uuid(),'generic_name'=>$generic,'brand_name'=>$brand,'strength'=>$strength,'dosage_form'=>$form,'route'=>'خوراکی','manufacturer'=>'نمونه','is_active'=>true,'description'=>'داروی نمونه؛ اطلاعات صرفاً نمایشی است.','created_at'=>$now,'updated_at'=>$now]);
        return $ids;
    }

    private function seedClinicalAndBilling(array $patients,array $doctors,array $rooms,array $services,?int $adminId,$now): void
    {
        $drugIds=DB::table('drugs')->pluck('id')->all();
        $encounters=[];
        for($i=0;$i<22;$i++) {
            $patient=$patients[$i]; $doctor=$doctors[$i%count($doctors)]; $service=$services[$i%count($services)];
            $start=Carbon::now()->subDays(1+($i%20))->setTime(9+($i%5),($i%2)*30);
            $appointmentId=DB::table('appointments')->insertGetId(['uuid'=>(string)Str::uuid(),'patient_id'=>$patient,'doctor_id'=>$doctor,'room_id'=>$rooms[$i%count($rooms)],'service_id'=>$service,'starts_at'=>$start,'ends_at'=>$start->copy()->addMinutes(30),'status'=>'completed','reason'=>'ویزیت دوره‌ای','created_by'=>$adminId,'created_at'=>$now,'updated_at'=>$now]);
            $encounterId=DB::table('clinical_encounters')->insertGetId(['uuid'=>(string)Str::uuid(),'patient_id'=>$patient,'doctor_id'=>$doctor,'appointment_id'=>$appointmentId,'started_at'=>$start,'completed_at'=>$start->copy()->addMinutes(20),'status'=>'completed','summary'=>'خلاصه ویزیت نمونه شماره '.($i+1),'created_by'=>$adminId,'created_at'=>$now,'updated_at'=>$now]);
            $encounters[]=$encounterId;
            DB::table('clinical_notes')->insert(['clinical_encounter_id'=>$encounterId,'chief_complaint'=>'مراجعه جهت بررسی وضعیت عمومی','history_of_present_illness'=>'شرح حال ساختگی برای نمایش پرونده','medical_history'=>$i%4===0?'سابقه بیماری زمینه‌ای در داده نمایشی':'' ,'allergies'=>$i%7===0?'حساسیت نمونه ثبت‌شده':'' ,'physical_examination'=>'معاینه عمومی؛ داده نمایشی','assessment'=>'وضعیت پایدار در نمونه نمایشی','treatment_plan'=>'پیگیری طبق نظر پزشک','created_at'=>$now,'updated_at'=>$now]);
            DB::table('clinical_vital_signs')->insert(['clinical_encounter_id'=>$encounterId,'temperature'=>36.5+($i%5)*0.1,'heart_rate'=>68+($i%18),'respiratory_rate'=>15+($i%4),'systolic_bp'=>110+($i%25),'diastolic_bp'=>70+($i%12),'oxygen_saturation'=>97+($i%3),'height_cm'=>160+($i%30),'weight_kg'=>55+($i%35),'bmi'=>round((55+($i%35))/pow((1.6+($i%30)/100),2),2),'recorded_by'=>$adminId,'recorded_at'=>$start,'created_at'=>$now,'updated_at'=>$now]);
            DB::table('clinical_diagnoses')->insert(['clinical_encounter_id'=>$encounterId,'code'=>null,'code_system'=>null,'description'=>['معاینه عمومی','سردرد خفیف','پیگیری فشار خون','مشاوره تغذیه'][$i%4],'diagnosis_type'=>'primary','is_confirmed'=>true,'notes'=>'تشخیص نمونه نمایشی','recorded_by'=>$adminId,'created_at'=>$now,'updated_at'=>$now]);
            $prescriptionId=DB::table('prescriptions')->insertGetId(['uuid'=>(string)Str::uuid(),'clinical_encounter_id'=>$encounterId,'patient_id'=>$patient,'doctor_id'=>$doctor,'status'=>'issued','issued_at'=>$start->copy()->addMinutes(20),'notes'=>'نسخه نمایشی','created_by'=>$adminId,'created_at'=>$now,'updated_at'=>$now]);
            DB::table('prescription_items')->insert(['prescription_id'=>$prescriptionId,'drug_id'=>$drugIds[$i%count($drugIds)],'generic_name'=>'Acetaminophen','brand_name'=>'استامینوفن','strength'=>'500 mg','dosage_form'=>'قرص','dose'=>'۱','dose_unit'=>'قرص','route'=>'خوراکی','frequency'=>'هر ۸ ساعت در صورت نیاز','duration_value'=>3,'duration_unit'=>'روز','quantity'=>9,'quantity_unit'=>'عدد','refills'=>0,'instructions'=>'نمونه نمایشی؛ مصرف واقعی فقط با تجویز پزشک.','sort_order'=>1,'created_at'=>$now,'updated_at'=>$now]);
            $amount=850000+($i%4)*150000;
            $invoiceId=DB::table('invoices')->insertGetId(['uuid'=>(string)Str::uuid(),'invoice_number'=>sprintf('DEMO-INV-%05d',$i+1),'patient_id'=>$patient,'clinical_encounter_id'=>$encounterId,'appointment_id'=>$appointmentId,'status'=>$i%4===0?'partially_paid':'paid','currency'=>'IRR','subtotal'=>$amount,'discount_amount'=>0,'tax_amount'=>0,'total_amount'=>$amount,'paid_amount'=>$i%4===0?$amount/2:$amount,'due_amount'=>$i%4===0?$amount/2:0,'issued_date'=>$start->toDateString(),'created_by'=>$adminId,'created_at'=>$now,'updated_at'=>$now]);
            DB::table('invoice_items')->insert(['invoice_id'=>$invoiceId,'item_type'=>'service','reference_id'=>$service,'description'=>'خدمت پزشکی نمونه','quantity'=>1,'unit_price'=>$amount,'discount_amount'=>0,'tax_amount'=>0,'total_amount'=>$amount,'sort_order'=>1,'created_at'=>$now,'updated_at'=>$now]);
            DB::table('payments')->insert(['uuid'=>(string)Str::uuid(),'invoice_id'=>$invoiceId,'payment_method'=>$i%2?'card':'cash','amount'=>$i%4===0?$amount/2:$amount,'currency'=>'IRR','status'=>'completed','transaction_reference'=>sprintf('DEMO-PAY-%05d',$i+1),'paid_at'=>$start->copy()->addMinutes(25),'received_by'=>$adminId,'created_at'=>$now,'updated_at'=>$now]);
        }

        // Today's schedule and future appointments create a populated calendar.
        for($i=0;$i<12;$i++) {
            $start=Carbon::today()->addHours(9+($i%6))->addMinutes(($i%2)*30);
            DB::table('appointments')->insert(['uuid'=>(string)Str::uuid(),'patient_id'=>$patients[22+$i%8],'doctor_id'=>$doctors[$i%count($doctors)],'room_id'=>$rooms[$i%count($rooms)],'service_id'=>$services[$i%count($services)],'starts_at'=>$start,'ends_at'=>$start->copy()->addMinutes(30),'status'=>$i%5===0?'cancelled':($i%4===0?'confirmed':'scheduled'),'reason'=>'نوبت نمونه','created_by'=>$adminId,'created_at'=>$now,'updated_at'=>$now]);
        }
    }

    private function seedCounters($now): void
    {
        if(!Schema::hasTable('practice_counters')) return;
        foreach([['patient','PAT',30],['appointment','APT',34],['invoice','INV',22],['prescription','RX',22]] as [$key,$prefix,$value]) DB::table('practice_counters')->insert(['key'=>$key,'prefix'=>$prefix,'current_value'=>$value,'padding'=>6,'created_at'=>$now,'updated_at'=>$now]);
    }
}
