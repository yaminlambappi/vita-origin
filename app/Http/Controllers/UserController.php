<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\RoleUser;
use App\Models\User;
use App\Services\FileUploadService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Yajra\DataTables\DataTables;

class UserController extends Controller
{
    private const BULK_UPLOAD_COLUMNS = ['name', 'userid', 'gender', 'designation', 'phone', 'email', 'address'];

    public function __construct(protected FileUploadService $fileUploadService) {}

    public function index()
    {
        if (request()->wantsJson()) {
            $users = User::query()
                ->with('role')
                ->when(request()->role_id, function ($q) {
                    $q->where('primary_role_id', request()->role_id);
                })
                ->staff();

            return DataTables::of($users)
                ->addIndexColumn()
                ->addColumn('image', function ($row) {
                    return '<img src="' . $row->photo_url . '" alt="User photo" class="img-thumbnail rounded-circle" style="max-height: 70px; max-width: 70px; object-fit: cover;">';
                })
                ->editColumn('name', function ($row) {
                    return '<a href="' . route('users.show', $row->id) . '" class="text-primary text-hover-gray-700 fs-6 fw-bold">' . e($row->name) . '</a>
                        <br><small>User ID: ' . e($row->userid) . ' </small>';
                })
                ->editColumn('role', function ($row) {
                    return $row->role->title ?? '';
                })
                ->editColumn('status', function ($row) {
                    return $row->toggleButton(route('users.update-status', $row->id));
                })
                ->addColumn('action', function ($row) {
                    $btn = '<a href="' . route('users.password-reset', ['user' => $row->id]) . '"
                        title="Reset Password"
                        onClick="return confirmPasswordReset()"
                        class="btn btn-light-success btn-icon btn-sm me-2"><i class="fa-solid fa-key"></i></a>';

                    $btn .= $row->editButton(route('users.edit', ['user' => $row->id]));
                    $btn .= $row->deleteButton(route('users.destroy', ['user' => $row->id]));

                    return $btn;
                })
                ->editColumn('last_login', function ($row) {
                    return $row->last_login ? $row->last_login->format('d M Y h:i a') : '-';
                })
                ->rawColumns(['status', 'action', 'name', 'image'])
                ->make(true);
        }

        $roles = Role::active()->get();

        return view('users.index', compact('roles'));
    }

    public function create()
    {
        $roles = Role::active()->get();

        return view('users.create', compact('roles'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'designation' => ['required', 'string', 'max:200'],
            'userid' => ['required', 'string', 'max:40', 'unique:users,userid'],
            'phone' => ['required', 'string', 'max:30'],
            'primary_role_id' => ['required', 'integer', 'exists:roles,id'],
            'dob' => ['nullable', 'date', 'before:today'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'gender' => ['required', 'integer', 'in:1,2,3'],
            'password' => ['nullable', 'string', 'min:4'],
        ], [
            'primary_role_id.required' => 'The `User role` field is required.',
        ]);

        try {
            $plainPassword = filled($validated['password'] ?? null)
                ? (string) $validated['password']
                : (string) config('app.user_default_password', 'password');

            $validated['password'] = Hash::make($plainPassword);
            $validated['is_active'] = 1;
            $validated['can_access_admin_panel'] = 1;
            $validated['updated_by'] = auth()->id();

            DB::transaction(function () use ($validated) {
                $user = User::create($validated);

                RoleUser::create([
                    'role_id' => $validated['primary_role_id'],
                    'user_id' => $user->id,
                    'is_primary' => 1,
                ]);
            });

            flash()->success('Successfully created');

            return redirect()->route('users.index');
        } catch (\Exception $e) {
            flash()->error($e->getMessage());
        }

        return back()->withInput($request->all());
    }

    public function show(User $user)
    {
        return view('users.show', compact('user'));
    }

    public function edit(User $user)
    {
        return view('users.edit', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'designation' => ['required', 'string', 'max:200'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'dob' => ['nullable', 'date', 'before:today'],
            'photo' => ['nullable', 'image', 'max:2048'],
            'password' => ['nullable', 'string', 'min:4'],
        ]);

        try {
            if ($request->hasFile('photo')) {
                $validated['photo'] = $this->fileUploadService->upload('photo', 'user');
            }

            if (filled($validated['password'] ?? null)) {
                $validated['password'] = Hash::make((string) $validated['password']);
            } else {
                unset($validated['password']);
            }

            $validated['updated_by'] = auth()->id();

            $user->update($validated);

            flash()->success('Successfully updated');

            return redirect()->route('users.index');
        } catch (\Exception $e) {
            flash()->error($e->getMessage());
        }

        return back()->withInput($request->all());
    }

    public function destroy(User $user)
    {
        try {
            // Free up the unique userid so it can be reused after a soft delete
            $user->userid = $user->userid . '_deleted_' . time();
            $user->save();

            $user->delete();
            flash()->success('User deleted successfully');
        } catch (\Exception $e) {
            flash()->error('User delete failed.');
        }

        return back();
    }

    public function updateStatus(Request $request, $id)
    {
        try {
            $user = User::findOrFail($id);
            $user->is_active = $request->toggle_input == 'true' ? 1 : 0;
            $user->save();

            return true;
        } catch (\Exception $e) {
            return false;
        }
    }

    public function passwordReset(User $user)
    {
        try {
            $user->password = Hash::make(config('app.user_default_password'));
            $user->is_password_changed = 0;
            $user->save();
            flash()->success('Password reset successfully');
        } catch (\Exception $e) {
            flash()->error($e->getMessage());
        }

        return back();
    }

    public function bulkUpload(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'user_bulk_excel' => 'required|file|mimes:xlsx,xls',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $columnList = implode(', ', self::BULK_UPLOAD_COLUMNS);

        try {
            $rows = IOFactory::load($request->file('user_bulk_excel')->getPathname())
                ->getActiveSheet()
                ->toArray();

            if (count($rows[0] ?? []) < count(self::BULK_UPLOAD_COLUMNS)) {
                return back()->withError("Invalid format. Required columns: {$columnList}");
            }

            $roleId = Role::where('slug', 'user')->value('id');
            if (! $roleId) {
                return back()->withError('Import failed. The `user` role does not exist.');
            }

            $password = Hash::make(config('app.user_default_password'));
            $success = 0;
            $importErrors = [];

            foreach (array_slice($rows, 1) as $index => $row) {
                $line = $index + 2;

                [$name, $userid, $gender, $designation, $phone, $email, $address] = array_map(
                    fn ($value) => trim((string) $value),
                    array_slice($row, 0, count(self::BULK_UPLOAD_COLUMNS))
                );
                $gender = strtolower($gender);

                if ($name === '' || $userid === '' || $designation === '' || $phone === '') {
                    $importErrors[] = "Row $line: Missing required fields.";

                    continue;
                }

                if (User::where('userid', $userid)->exists()) {
                    $importErrors[] = "Row $line: User ID '$userid' already exists.";

                    continue;
                }

                try {
                    DB::transaction(function () use ($name, $userid, $gender, $designation, $phone, $email, $address, $password, $roleId) {
                        $user = User::create([
                            'name' => $name,
                            'userid' => $userid,
                            'gender' => ['male' => 1, 'female' => 2][$gender] ?? null,
                            'designation' => $designation,
                            'phone' => $phone,
                            'email' => $email ?: null,
                            'address' => $address ?: null,
                            'password' => $password,
                            'is_active' => 1,
                            'primary_role_id' => $roleId,
                            'updated_by' => auth()->id(),
                        ]);

                        RoleUser::create([
                            'role_id' => $roleId,
                            'user_id' => $user->id,
                            'is_primary' => 1,
                        ]);
                    });

                    $success++;
                } catch (\Throwable $e) {
                    $importErrors[] = "Row $line: " . $e->getMessage();
                }
            }

            if ($success === 0) {
                return back()->withError('Import failed. All rows have errors.')
                    ->with('import_errors', $importErrors);
            }

            $message = "$success user(s) imported successfully.";
            if ($importErrors) {
                $message .= ' ' . count($importErrors) . ' row(s) skipped.';
            }

            return back()->withSuccess($message)
                ->with('import_errors', $importErrors);
        } catch (\Throwable $e) {
            return back()->withError('Import error: ' . $e->getMessage());
        }
    }
}
