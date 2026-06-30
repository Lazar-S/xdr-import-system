<?php

namespace Tests\Unit;

use App\Imports\Xdr\CdrRecordParser;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class CdrRecordParserTest extends TestCase
{
    private function validFields(): array
    {
        $line = '18.1.41|101|t|2|CRCE|CDR|crce02.prod.mtel|2023-03-27T04:23:16.367+0000|2023-03-27T04:14:24.000+0000|2/7216734824/DATA/100/cb3faa68678e705799f7c3ef3d428ca8|1|1|7216734824|41798123457|POSTPAID|ACTIVE||1|NONE|OK|||133512|18.1.41|FinalCommit|BasicSession|1|228692000011950|41798123457|false||n/a||Data|web.mtel.ch|100||GPRS|false|4178|Switzerland (CHE)|Home On-Net|2023-03-27T04:14:24.000+0000|0|532365|521365|0|0|20949|51200|20949|20949|51200|51200|0|0|ggsn01.mtel.at;3888879263;220;64152|false|102007||15836516|102007|50|50|7271349938|MB|4997018|PREPAID|OK|1020020000652|||"{""accessType"":""4G"",""segmentEndTimestamp"":1679890985365,""subscriberLocationDetailedId"":""[MCCMNC][22803][eNB][110138][CI][23]@10.14.0.140"",""unchargedOverageUnits"":0}"';

        return str_getcsv($line, '|', '"', '\\');
    }

    public function test_it_parses_a_valid_cdr_record(): void
    {
        $parser = new CdrRecordParser();

        $record = $parser->parse($this->validFields());

        $this->assertSame(101, $record['ticket_type_id']);
        $this->assertTrue($record['success']);
        $this->assertSame('CRCE', $record['application']);
        $this->assertSame('CDR', $record['ticket_type']);
        $this->assertSame('Data', $record['traffic_type']);
        $this->assertSame('41798123457', $record['subscriber_address']);

        $this->assertIsArray($record['additional_rating_info']);
        $this->assertSame('4G', $record['additional_rating_info']['accessType']);
    }

    public function test_it_rejects_records_with_wrong_field_count(): void
    {
        $parser = new CdrRecordParser();

        $fields = $this->validFields();
        array_pop($fields);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Expected 73 fields');

        $parser->parse($fields);
    }

    public function test_it_accepts_all_documented_cdr_ticket_type_ids(): void
    {
        $parser = new CdrRecordParser();

        foreach ([100, 101, 102] as $ticketTypeId) {
            $fields = $this->validFields();
            $fields[1] = (string) $ticketTypeId;

            $record = $parser->parse($fields);

            $this->assertSame($ticketTypeId, $record['ticket_type_id']);
        }
    }

    public function test_it_rejects_non_cdr_ticket_type_ids(): void
    {
        $parser = new CdrRecordParser();

        $fields = $this->validFields();
        $fields[1] = '130';

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Record is not a CRCE CDR ticket');

        $parser->parse($fields);
    }

    public function test_it_rejects_non_cdr_ticket_type_name(): void
    {
        $parser = new CdrRecordParser();

        $fields = $this->validFields();
        $fields[5] = 'CONF';

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Expected ticket_type CDR');

        $parser->parse($fields);
    }
}
