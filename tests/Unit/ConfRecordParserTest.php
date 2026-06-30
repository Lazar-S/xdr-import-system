<?php

namespace Tests\Unit;

use App\Imports\Xdr\ConfRecordParser;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class ConfRecordParserTest extends TestCase
{
    private function validFields(): array
    {
        $line = '18.1|130|t|2|CRCE|CONF|crce02.prod.mtel|2023-03-13T13:00:34.631+0000|2023-03-13T13:00:34.631+0000|pre2postConversion@crce02.prod.mtel52976355234376669116388|1|1|6070155108|41784654321|POSTPAID|INSTALLED||1|NONE|OK|||124440|18.1|pre2postConversion||1|||CRM|mtel-logosoft|German|228692000001768|INSTALLED|102012|102012||0||||0|0|0|0|0|||0||||||||OK||""';

        return str_getcsv($line, '|', '"', '\\');
    }

    public function test_it_parses_a_valid_conf_record(): void
    {
        $parser = new ConfRecordParser();

        $record = $parser->parse($this->validFields());

        $this->assertSame(130, $record['ticket_type_id']);
        $this->assertTrue($record['success']);
        $this->assertSame('CRCE', $record['application']);
        $this->assertSame('CONF', $record['ticket_type']);
        $this->assertSame('pre2postConversion', $record['crce_operation']);
        $this->assertSame('CRM', $record['service_type']);
        $this->assertSame('German', $record['subscriber_language']);
        $this->assertSame('228692000001768', $record['imsi']);
        $this->assertSame('OK', $record['crce_result_code']);
    }

    public function test_it_rejects_records_with_wrong_field_count(): void
    {
        $parser = new ConfRecordParser();

        $fields = $this->validFields();
        array_pop($fields);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Expected 59 fields');

        $parser->parse($fields);
    }

    public function test_it_rejects_non_conf_ticket_type_ids(): void
    {
        $parser = new ConfRecordParser();

        $fields = $this->validFields();
        $fields[1] = '101';

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Record is not a CRCE CONF ticket');

        $parser->parse($fields);
    }

    public function test_it_rejects_non_conf_ticket_type_name(): void
    {
        $parser = new ConfRecordParser();

        $fields = $this->validFields();
        $fields[5] = 'CDR';

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Expected ticket_type CONF');

        $parser->parse($fields);
    }
}
