<?php

namespace App\Imports;

use App\Models\Member;
use App\Models\Package;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class MembersImport implements ToCollection, WithHeadingRow, WithChunkReading
{
    public $totalCount = 0;
    public $importedCount = 0;
    public $skippedCount = 0;

    protected $processedEmails = [];
    protected $basicPackageId;

    public function __construct()
    {
        $this->basicPackageId = Package::where('name', 'Basic')->value('id');
    }

    public function collection(Collection $rows)
    {
        $this->totalCount += $rows->count();

        // Fetch existing emails for this chunk in a single query
        $emails = $rows->pluck('email')
            ->filter()
            ->map(fn($email) => strtolower(trim($email)))
            ->toArray();

        // $existingEmails = Member::whereIn('email', $emails)
        $existingMembers = Member::whereIn('email', $emails)
            ->get()
            ->keyBy(function ($member) {
                return strtolower($member->email);
            });

        foreach ($rows as $row) {

            $data = [
                'name' => isset($row['name']) ? trim($row['name']) : null,
                'email' => isset($row['email']) ? trim($row['email']) : null,
                'phone' => isset($row['phone']) ? trim($row['phone']) : null,
                'joining_date' => isset($row['joining_date']) ? trim($row['joining_date']) : null,
                'expire_date' => isset($row['expire_date']) ? trim($row['expire_date']) : null,
                'company' => isset($row['company']) ? trim($row['company']) : null,
                'address' => isset($row['address']) ? trim($row['address']) : null,
                'chapter' => isset($row['chapter']) ? trim($row['chapter']) : null,
                'designation' => isset($row['designation']) ? trim($row['designation']) : null,
                'status' => isset($row['status']) ? strtolower(trim($row['status'])) : 'active',
            ];

            // Convert Excel dates
            foreach (['joining_date', 'expire_date'] as $field) {
                if (!empty($data[$field])) {
                    try {
                        if (is_numeric($data[$field])) {
                            $data[$field] = Carbon::instance(
                                ExcelDate::excelToDateTimeObject($data[$field])
                            )->format('Y-m-d');
                        } else {
                            $data[$field] = Carbon::parse($data[$field])->format('Y-m-d');
                        }
                    } catch (\Exception $e) {
                        $data[$field] = null;
                    }
                }
            }

            // Normalize status
            if (!in_array($data['status'], ['active', 'inactive'])) {
                $data['status'] = 'active';
            }

            // Validate
            $validator = Validator::make($data, [
                'name' => 'required|string|max:255',
                'email' => 'required|email|max:255',
                'joining_date' => 'nullable|date',
                'expire_date' => 'nullable|date|after:joining_date',
            ]);

            if ($validator->fails()) {
                $this->skippedCount++;
                continue;
            }

            $email = strtolower($data['email']);

            // Skip duplicate emails within the same Excel file
            if (in_array($email, $this->processedEmails)) {
                $this->skippedCount++;
                continue;
            }

            $member = $existingMembers->get($email);
            if ($member) {

                $member->update([
                    'name'          => $data['name'],
                    'phone'         => $data['phone'],
                    'company'       => $data['company'],
                    'address'       => $data['address'],
                    'joining_date'  => $data['joining_date'],
                    'expire_date'   => $data['expire_date'],
                    'chapter'       => $data['chapter'],
                    'designation'   => $data['designation'],
                    'status'        => $data['status'],
                ]);
            } else {

                Member::create([
                    'name'          => $data['name'],
                    'email'         => $email,
                    'phone'         => $data['phone'],
                    'password'      => Hash::make('BNI@' . $data['phone']),
                    'company'       => $data['company'],
                    'address'       => $data['address'],
                    'joining_date'  => $data['joining_date'],
                    'expire_date'   => $data['expire_date'],
                    'chapter'       => $data['chapter'],
                    'designation'   => $data['designation'],
                    'status'        => $data['status'],
                    'package_id'    => $this->basicPackageId,
                ]);
            }

            $this->processedEmails[] = $email;
            $this->importedCount++;
        }
    }

    public function chunkSize(): int
    {
        return 200;
    }
}

// namespace App\Imports;

// use App\Models\Member;
// use Illuminate\Support\Collection;
// use Maatwebsite\Excel\Concerns\ToCollection;
// use Maatwebsite\Excel\Concerns\WithHeadingRow;
// use Illuminate\Support\Facades\Validator;
// use Illuminate\Support\Facades\Hash;
// use App\Models\Package;
// use Carbon\Carbon;
// use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;


// class MembersImport implements ToCollection, WithHeadingRow
// {


//     public $totalCount = 0;
//     public $importedCount = 0;
//     public $skippedCount = 0;

//     protected $processedEmails = [];
//     protected $basicPackageId;

//     public function __construct()
//     {
//         $this->basicPackageId = Package::where('name', 'Basic')->value('id');
//     }

//     public function collection(Collection $rows)
//     {
//         $this->totalCount = $rows->count();

//         foreach ($rows as $row) {
        
//             $data = [
//                 'name' => isset($row['name']) ? trim($row['name']) : null,
//                 'email' => isset($row['email']) ? trim($row['email']) : null,
//                 'phone' => isset($row['phone']) ? trim($row['phone']) : null,
//                 'joining_date' => isset($row['joining_date']) ? trim($row['joining_date']) : null,
//                 'expire_date' => isset($row['expire_date']) ? trim($row['expire_date']) : null,
//                 'company' => isset($row['company']) ? trim($row['company']) : null,
//                 'address' => isset($row['address']) ? trim($row['address']) : null,
//                 'chapter' => isset($row['chapter']) ? trim($row['chapter']) : null,
//                 'designation' => isset($row['designation']) ? trim($row['designation']) : null,
//                 'status' => isset($row['status']) ? strtolower(trim($row['status'])) : 'active',
//             ];
          
//             foreach (['joining_date', 'expire_date'] as $field) {
//                 if (!empty($data[$field])) {
//                     if (is_numeric($data[$field])) {
//                         $data[$field] = Carbon::instance(
//                             ExcelDate::excelToDateTimeObject($data[$field])
//                         )->format('Y-m-d');
//                     } else {
//                         $data[$field] = Carbon::parse($data[$field])->format('Y-m-d');
//                     }
//                 }
//             }
          
//             if (!in_array($data['status'], ['active', 'inactive'])) {
//                 $data['status'] = 'active';
//             }

         
//             $validator = Validator::make($data, [
//                 'name' => 'required|string|max:255',
//                 'email' => 'required|email|max:255',
//                 'joining_date' => 'nullable|date',
//                 'expire_date' => 'nullable|date|after:joining_date',
//             ]);
      

//             if ($validator->fails()) {
//                 $this->skippedCount++;
//                 continue;
//             }

//             $email = strtolower($data['email']);

            
//             if (in_array($email, $this->processedEmails) || Member::where('email', $email)->exists()) {
//                 $this->skippedCount++;
//                 continue;
//             }

          
//             Member::create([
//                 'name' => $data['name'],
//                 'email' => $email,
//                 'phone' => $data['phone'],
//                 'password' => Hash::make('BNI@' . $data['phone']),
//                 'company' => $data['company'],
//                 'address' => $data['address'],
//                 'joining_date' => $data['joining_date'],
//                 'expire_date' => $data['expire_date'],
//                 'chapter' => $data['chapter'],
//                 'designation' => $data['designation'],
//                 'status' => $data['status'],
//                 'package_id' => $this->basicPackageId,
//             ]);


//             $this->processedEmails[] = $email;
//             $this->importedCount++;
//         }
//     }
// }
