<?php

namespace App\Services\Sync;

use App\Models\SyncDevice;
use App\Models\SyncRecord;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SyncService
{
    protected array $allowedTables = [
        'customers',
        'buildings',
        'projects',
        'project_contracts',
        'project_tasks',
        'employees',
        'project_employees',
        'employee_attendance',
        'employee_advances',
        'employee_expenses',
        'employee_salary_records',
        'employee_settlements',
        'customer_payments',
        'suppliers',
        'expenses',
        'accounts',
        'transactions',
        'documents',
    ];

    protected array $financialTables = [
        'customer_payments',
        'employee_advances',
        'employee_settlements',
        'transactions',
    ];

    protected array $tableModelMap = [
        'customers' => \App\Models\Customer::class,
        'buildings' => \App\Models\Building::class,
        'projects' => \App\Models\Project::class,
        'project_contracts' => \App\Models\ProjectContract::class,
        'project_tasks' => \App\Models\ProjectTask::class,
        'employees' => \App\Models\Employee::class,
        'project_employees' => \App\Models\ProjectEmployee::class,
        'employee_attendance' => \App\Models\EmployeeAttendance::class,
        'employee_advances' => \App\Models\EmployeeAdvance::class,
        'employee_expenses' => \App\Models\EmployeeExpense::class,
        'employee_salary_records' => \App\Models\EmployeeSalaryRecord::class,
        'employee_settlements' => \App\Models\EmployeeSettlement::class,
        'customer_payments' => \App\Models\CustomerPayment::class,
        'suppliers' => \App\Models\Supplier::class,
        'expenses' => \App\Models\Expense::class,
        'accounts' => \App\Models\Account::class,
        'transactions' => \App\Models\Transaction::class,
        'documents' => \App\Models\Document::class,
    ];

    public function registerDevice(array $data): SyncDevice
    {
        $userId = $data['user_id'] ?? request()->user()->id;

        return SyncDevice::updateOrCreate(
            [
                'user_id' => $userId,
                'device_uuid' => $data['device_uuid'],
            ],
            [
                'device_name' => $data['device_name'] ?? null,
                'platform' => $data['platform'] ?? null,
                'is_active' => true,
                'last_sync_at' => now(),
            ]
        );
    }

    public function push(string $deviceUuid, array $changes): array
    {
        $userId = request()->user()->id;
        $accepted = [];
        $rejected = [];
        $conflicts = [];

        foreach ($changes as $change) {
            $table = $change['table'];
            $recordId = $change['record_id'];
            $operation = $change['operation'];
            $version = $change['version'];
            $data = $change['data'] ?? [];

            if (!in_array($table, $this->allowedTables)) {
                $rejected[] = [
                    'record_id' => $recordId,
                    'table' => $table,
                    'reason' => 'Table not allowed for sync',
                ];
                continue;
            }

            $modelClass = $this->tableModelMap[$table] ?? null;
            if (!$modelClass) {
                $rejected[] = [
                    'record_id' => $recordId,
                    'table' => $table,
                    'reason' => 'Unknown table model mapping',
                ];
                continue;
            }

            try {
                DB::transaction(function () use (
                    $userId, $deviceUuid, $table, $recordId, $operation, $version, $data, $modelClass,
                    &$accepted, &$rejected, &$conflicts
                ) {
                    $existing = DB::table($table)->where('id', $recordId)->first();

                    switch ($operation) {
                        case 'create':
                            if ($existing) {
                                $conflicts[] = [
                                    'record_id' => $recordId,
                                    'table' => $table,
                                    'reason' => 'Record already exists',
                                    'server_data' => $existing,
                                ];
                                return;
                            }

                            $data['id'] = $recordId;
                            $data['user_id'] = $userId;
                            $data['created_at'] = now();
                            $data['updated_at'] = now();

                            DB::table($table)->insert($data);

                            $this->recordSync($userId, $deviceUuid, $table, $recordId, 'create', $version, $data);
                            $accepted[] = ['record_id' => $recordId, 'table' => $table, 'operation' => 'create'];
                            break;

                        case 'update':
                            if (!$existing) {
                                $rejected[] = [
                                    'record_id' => $recordId,
                                    'table' => $table,
                                    'reason' => 'Record not found',
                                ];
                                return;
                            }

                            if (in_array($table, $this->financialTables)) {
                                $status = $existing->status ?? null;
                                if (in_array($status, ['confirmed', 'completed', 'reversed'])) {
                                    $rejected[] = [
                                        'record_id' => $recordId,
                                        'table' => $table,
                                        'reason' => 'Cannot modify confirmed financial record',
                                    ];
                                    return;
                                }
                            }

                            $lastSync = SyncRecord::where('record_id', $recordId)
                                ->where('table_name', $table)
                                ->orderByDesc('version')
                                ->first();

                            $serverVersion = $lastSync ? $lastSync->version : 1;
                            if ($serverVersion > $version) {
                                $conflicts[] = [
                                    'record_id' => $recordId,
                                    'table' => $table,
                                    'reason' => 'Server has newer version',
                                    'server_version' => $serverVersion,
                                    'client_version' => $version,
                                    'server_data' => $existing,
                                ];
                                return;
                            }

                            $data['updated_at'] = now();
                            unset($data['id'], $data['user_id'], $data['created_at']);

                            DB::table($table)->where('id', $recordId)->update($data);

                            $this->recordSync($userId, $deviceUuid, $table, $recordId, 'update', $version, $data);
                            $accepted[] = ['record_id' => $recordId, 'table' => $table, 'operation' => 'update'];
                            break;

                        case 'delete':
                            if (!$existing) {
                                $accepted[] = ['record_id' => $recordId, 'table' => $table, 'operation' => 'delete'];
                                return;
                            }

                            if (in_array($table, $this->financialTables)) {
                                $rejected[] = [
                                    'record_id' => $recordId,
                                    'table' => $table,
                                    'reason' => 'Cannot delete financial records; use reversal',
                                ];
                                return;
                            }

                            if (DB::getSchemaBuilder()->hasColumn($table, 'deleted_at')) {
                                DB::table($table)->where('id', $recordId)->update(['deleted_at' => now()]);
                            } else {
                                DB::table($table)->where('id', $recordId)->delete();
                            }

                            $this->recordSync($userId, $deviceUuid, $table, $recordId, 'delete', $version, []);
                            $accepted[] = ['record_id' => $recordId, 'table' => $table, 'operation' => 'delete'];
                            break;

                        default:
                            $rejected[] = [
                                'record_id' => $recordId,
                                'table' => $table,
                                'reason' => "Unknown operation: {$operation}",
                            ];
                    }
                });
            } catch (\Throwable $e) {
                $rejected[] = [
                    'record_id' => $recordId,
                    'table' => $table,
                    'reason' => 'Server error: ' . $e->getMessage(),
                ];
            }
        }

        // Update device last sync time
        SyncDevice::where('user_id', request()->user()->id)
            ->where('device_uuid', $deviceUuid)
            ->update(['last_sync_at' => now()]);

        return [
            'accepted' => $accepted,
            'rejected' => $rejected,
            'conflicts' => $conflicts,
        ];
    }

    public function pull(string $deviceUuid, ?string $cursor): array
    {
        $userId = request()->user()->id;
        $perPage = 100;

        $cursorTime = $cursor ? \Carbon\Carbon::parse($cursor) : null;

        $changes = [];
        $deleted = [];
        $latestTimestamp = $cursorTime;

        foreach ($this->allowedTables as $table) {
            $query = DB::table($table)->where('user_id', $userId);

            if ($cursorTime) {
                $query->where('updated_at', '>', $cursorTime);
            }

            $records = $query->orderBy('updated_at')->limit($perPage)->get();

            foreach ($records as $record) {
                $recordArray = (array) $record;
                $recordTimestamp = \Carbon\Carbon::parse($recordArray['updated_at']);

                if (!$latestTimestamp || $recordTimestamp->gt($latestTimestamp)) {
                    $latestTimestamp = $recordTimestamp;
                }

                if (isset($recordArray['deleted_at']) && $recordArray['deleted_at'] !== null) {
                    $deleted[] = [
                        'table' => $table,
                        'record_id' => $recordArray['id'],
                        'deleted_at' => $recordArray['deleted_at'],
                    ];
                } else {
                    $changes[] = [
                        'table' => $table,
                        'record_id' => $recordArray['id'],
                        'data' => $recordArray,
                        'updated_at' => $recordArray['updated_at'],
                    ];
                }
            }
        }

        $nextCursor = $latestTimestamp ? $latestTimestamp->toIso8601String() : $cursor;

        SyncDevice::where('user_id', $userId)
            ->where('device_uuid', $deviceUuid)
            ->update(['last_sync_at' => now()]);

        return [
            'changes' => $changes,
            'deleted' => $deleted,
            'next_cursor' => $nextCursor,
            'server_timestamp' => now()->toIso8601String(),
            'has_more' => count($changes) >= $perPage || count($deleted) > 0,
        ];
    }

    public function bootstrap(): array
    {
        $userId = request()->user()->id;
        $data = [];

        $bootstrapOrder = [
            'customers',
            'buildings',
            'projects',
            'project_contracts',
            'project_tasks',
            'employees',
            'project_employees',
            'employee_attendance',
            'employee_advances',
            'employee_expenses',
            'employee_salary_records',
            'employee_settlements',
            'customer_payments',
            'suppliers',
            'expenses',
            'accounts',
            'transactions',
            'documents',
        ];

        foreach ($bootstrapOrder as $table) {
            $query = DB::table($table)->where('user_id', $userId);

            if (DB::getSchemaBuilder()->hasColumn($table, 'deleted_at')) {
                $query->whereNull('deleted_at');
            }

            $data[$table] = $query->get();
        }

        return [
            'data' => $data,
            'server_timestamp' => now()->toIso8601String(),
            'tables' => $bootstrapOrder,
        ];
    }

    public function getStatus(string $deviceUuid): array
    {
        $userId = request()->user()->id;

        $device = SyncDevice::where('user_id', $userId)
            ->where('device_uuid', $deviceUuid)
            ->first();

        $pendingCount = 0;
        $failedCount = 0;

        if ($device) {
            $lastSync = $device->last_sync_at;

            if ($lastSync) {
                foreach ($this->allowedTables as $table) {
                    $pendingCount += DB::table($table)
                        ->where('user_id', $userId)
                        ->where('updated_at', '>', $lastSync)
                        ->count();
                }
            }
        }

        return [
            'device' => $device ? [
                'device_uuid' => $device->device_uuid,
                'device_name' => $device->device_name,
                'platform' => $device->platform,
                'last_sync_at' => $device->last_sync_at?->toIso8601String(),
                'is_active' => $device->is_active,
            ] : null,
            'pending_records' => $pendingCount,
            'failed_records' => $failedCount,
            'server_timestamp' => now()->toIso8601String(),
        ];
    }

    protected function recordSync(int $userId, string $deviceUuid, string $table, string $recordId, string $operation, int $version, array $data): void
    {
        SyncRecord::create([
            'user_id' => $userId,
            'device_uuid' => $deviceUuid,
            'table_name' => $table,
            'record_id' => $recordId,
            'operation' => $operation,
            'version' => $version,
            'payload_hash' => md5(json_encode($data)),
            'synced_at' => now(),
        ]);
    }
}
