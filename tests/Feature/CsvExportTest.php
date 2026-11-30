<?php

use App\Exports\CsvExport;
use App\Http\Middleware\UpdateLastActiveAt;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Exceptions;

// UpdateLastActiveAt needs seeded modules; it is unrelated to exports.
beforeEach(fn () => $this->withoutMiddleware(UpdateLastActiveAt::class));

test('admin exports stream as csv', function (string $route) {
    $this->actingAs(User::factory()->create(['role' => 'admin']));

    $response = $this->get(route($route));

    $response->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    expect($response->streamedContent())->toStartWith("\xEF\xBB\xBF");
})->with(['admin.users.export', 'admin.events.export', 'admin.reflections.export', 'admin.notes.export']);

test('event export neutralises formulas in user-controlled text', function () {
    config(['activitylog.enabled' => true]);
    $admin = User::factory()->create(['role' => 'admin']);
    activity('auth')->causedBy($admin)->withProperties(['source' => 'test'])->log('=HYPERLINK("http://evil")');

    $csv = $this->actingAs($admin)->get(route('admin.events.export'))->streamedContent();

    expect($csv)->toContain('"\'=HYPERLINK(""http://evil"")"')
        ->and($csv)->toContain('"{""source"":""test""}"');
});

test('csv cells escape formula prefixes only', function () {
    expect(CsvExport::cell('=1+1'))->toBe("'=1+1")
        ->and(CsvExport::cell('@SUM(A1)'))->toBe("'@SUM(A1)")
        ->and(CsvExport::cell('-'))->toBe('-')
        ->and(CsvExport::cell('plain'))->toBe('plain')
        ->and(CsvExport::cell(-5))->toBe(-5)
        ->and(CsvExport::cell(null))->toBeNull()
        ->and(CsvExport::cell(collect(['a' => 1])))->toBe('{"a":1}');
});

test('a failure mid-export is reported and flagged in the file', function () {
    Exceptions::fake();
    User::factory()->create();
    $export = new class extends CsvExport
    {
        public function query(): Builder
        {
            return User::query();
        }

        public function headings(): array
        {
            return ['ID'];
        }

        public function map(mixed $row): array
        {
            throw new RuntimeException('boom');
        }
    };

    ob_start();
    $export->download('x.csv')->sendContent();
    $csv = ob_get_clean();

    expect($csv)->toContain('EXPORT FAILED');
    Exceptions::assertReported(RuntimeException::class);
});
