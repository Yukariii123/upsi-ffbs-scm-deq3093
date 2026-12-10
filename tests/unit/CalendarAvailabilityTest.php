<?php

use App\Controllers\Calendar;
use App\Models\BookingModel;
use App\Models\FacilityModel;
use CodeIgniter\Config\Factories;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\ControllerTestTrait;

final class CalendarAvailabilityTest extends CIUnitTestCase
{
    use ControllerTestTrait;

    public function testDailyAvailabilityDoesNotApplyOneFacilitysBookingsToOtherFacilities(): void
    {
        $date = '2026-11-12';
        $codes = ['FSKIK-MKP1', 'FSKIK-BMU1'];
        $facilities = $this->createStub(FacilityModel::class);
        $facilities->method('findColumn')->willReturn($codes);
        Factories::injectMock('models', FacilityModel::class, $facilities);

        $bookings = $this->createMock(BookingModel::class);
        $bookings->expects($this->once())->method('occupancy')->with($codes, $date, $date)->willReturn([
            ['facility_code' => 'FSKIK-MKP1', 'starts_at' => '10:00:00', 'ends_at' => '12:00:00', 'status' => 'Pending'],
        ]);
        Factories::injectMock('models', BookingModel::class, $bookings);

        $this->request->setGlobal('get', ['date' => $date]);
        $result = $this->controller(Calendar::class)->execute('slots');
        $result->assertStatus(200);
        $states = json_decode($result->getJSON(), true, flags: JSON_THROW_ON_ERROR)['facilities'];

        $this->assertSame('Pending', $states['FSKIK-MKP1']['10-12']);
        $this->assertSame('Pending', $states['FSKIK-MKP1']['08-12']);
        $this->assertSame('Available', $states['FSKIK-BMU1']['10-12']);
    }
}
