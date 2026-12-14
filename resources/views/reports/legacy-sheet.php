<?php

declare(strict_types=1);

$columnCount = $blocks === [] ? 1 : count($blocks) * 5;
$rowCount = $blocks === [] ? 4 : $maxRows + 5;
$title = $chama['name'] . ' Legacy Member Report';
$subtitle = $reportNamePrefix . ' grouped export with color-coded member blocks.';

echo '<?xml version="1.0" encoding="UTF-8"?>';
?>
<?mso-application progid="Excel.Sheet"?>
<Workbook
    xmlns="urn:schemas-microsoft-com:office:spreadsheet"
    xmlns:o="urn:schemas-microsoft-com:office:office"
    xmlns:x="urn:schemas-microsoft-com:office:excel"
    xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet"
    xmlns:html="http://www.w3.org/TR/REC-html40"
>
    <DocumentProperties xmlns="urn:schemas-microsoft-com:office:office">
        <Title><?= e($title) ?></Title>
        <Author>Chama Manager</Author>
        <Company><?= e((string) $chama['name']) ?></Company>
    </DocumentProperties>
    <ExcelWorkbook xmlns="urn:schemas-microsoft-com:office:excel">
        <ProtectStructure>False</ProtectStructure>
        <ProtectWindows>False</ProtectWindows>
    </ExcelWorkbook>
    <Styles>
        <Style ss:ID="Default" ss:Name="Normal">
            <Alignment ss:Vertical="Center"/>
            <Font ss:FontName="Calibri" ss:Size="10" ss:Color="#0F172A"/>
        </Style>
        <Style ss:ID="ReportTitle">
            <Alignment ss:Vertical="Center"/>
            <Font ss:FontName="Calibri" ss:Size="14" ss:Bold="1" ss:Color="#0F172A"/>
        </Style>
        <Style ss:ID="ReportSubtitle">
            <Alignment ss:Vertical="Center"/>
            <Font ss:FontName="Calibri" ss:Size="10" ss:Color="#475569"/>
        </Style>
        <Style ss:ID="SpacerCell">
            <Interior ss:Color="#FFFFFF" ss:Pattern="Solid"/>
        </Style>
        <Style ss:ID="EmptyState">
            <Alignment ss:Vertical="Center"/>
            <Borders>
                <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
                <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
                <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
                <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#CBD5E1"/>
            </Borders>
            <Font ss:FontName="Calibri" ss:Size="10" ss:Color="#475569"/>
            <Interior ss:Color="#F8FAFC" ss:Pattern="Solid"/>
        </Style>
        <?php foreach ($blocks as $index => $block): ?>
            <?php $palette = $block['palette']; ?>
            <Style ss:ID="MemberHeader<?= $index ?>">
                <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
                <Borders>
                    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="<?= e($palette['border']) ?>"/>
                    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="<?= e($palette['border']) ?>"/>
                    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="<?= e($palette['border']) ?>"/>
                    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="<?= e($palette['border']) ?>"/>
                </Borders>
                <Font ss:FontName="Calibri" ss:Size="11" ss:Bold="1" ss:Color="#FFFFFF"/>
                <Interior ss:Color="<?= e($palette['header']) ?>" ss:Pattern="Solid"/>
            </Style>
            <Style ss:ID="MemberSubheader<?= $index ?>">
                <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
                <Borders>
                    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="<?= e($palette['border']) ?>"/>
                    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="<?= e($palette['border']) ?>"/>
                    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="<?= e($palette['border']) ?>"/>
                    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="<?= e($palette['border']) ?>"/>
                </Borders>
                <Font ss:FontName="Calibri" ss:Size="9" ss:Bold="1" ss:Color="<?= e($palette['text']) ?>"/>
                <Interior ss:Color="<?= e($palette['subheader']) ?>" ss:Pattern="Solid"/>
            </Style>
            <Style ss:ID="MemberDate<?= $index ?>">
                <Alignment ss:Horizontal="Left" ss:Vertical="Center"/>
                <Borders>
                    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="<?= e($palette['border']) ?>"/>
                    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="<?= e($palette['border']) ?>"/>
                    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="<?= e($palette['border']) ?>"/>
                    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="<?= e($palette['border']) ?>"/>
                </Borders>
                <Font ss:FontName="Calibri" ss:Size="10" ss:Color="<?= e($palette['text']) ?>"/>
                <Interior ss:Color="<?= e($palette['body']) ?>" ss:Pattern="Solid"/>
            </Style>
            <Style ss:ID="MemberValue<?= $index ?>">
                <Alignment ss:Horizontal="Right" ss:Vertical="Center"/>
                <Borders>
                    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="<?= e($palette['border']) ?>"/>
                    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="<?= e($palette['border']) ?>"/>
                    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="<?= e($palette['border']) ?>"/>
                    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="<?= e($palette['border']) ?>"/>
                </Borders>
                <Font ss:FontName="Calibri" ss:Size="10" ss:Color="<?= e($palette['text']) ?>"/>
                <Interior ss:Color="<?= e($palette['body']) ?>" ss:Pattern="Solid"/>
                <NumberFormat ss:Format="#,##0.00"/>
            </Style>
            <Style ss:ID="MemberEmpty<?= $index ?>">
                <Alignment ss:Horizontal="Center" ss:Vertical="Center"/>
                <Borders>
                    <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="<?= e($palette['border']) ?>"/>
                    <Border ss:Position="Left" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="<?= e($palette['border']) ?>"/>
                    <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="<?= e($palette['border']) ?>"/>
                    <Border ss:Position="Top" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="<?= e($palette['border']) ?>"/>
                </Borders>
                <Interior ss:Color="<?= e($palette['body']) ?>" ss:Pattern="Solid"/>
            </Style>
        <?php endforeach; ?>
    </Styles>
    <Worksheet ss:Name="Legacy Report">
        <Table ss:ExpandedColumnCount="<?= (int) $columnCount ?>" ss:ExpandedRowCount="<?= (int) $rowCount ?>" x:FullColumns="1" x:FullRows="1" ss:DefaultRowHeight="18">
            <?php if ($blocks === []): ?>
                <Column ss:Width="240"/>
            <?php else: ?>
                <?php foreach ($blocks as $block): ?>
                    <Column ss:Width="88"/>
                    <Column ss:Width="92"/>
                    <Column ss:Width="92"/>
                    <Column ss:Width="84"/>
                    <Column ss:Width="18"/>
                <?php endforeach; ?>
            <?php endif; ?>

            <Row ss:Height="24">
                <Cell ss:MergeAcross="<?= (int) ($columnCount - 1) ?>" ss:StyleID="ReportTitle">
                    <Data ss:Type="String"><?= e($title) ?></Data>
                </Cell>
            </Row>
            <Row ss:Height="18">
                <Cell ss:MergeAcross="<?= (int) ($columnCount - 1) ?>" ss:StyleID="ReportSubtitle">
                    <Data ss:Type="String"><?= e($subtitle) ?></Data>
                </Cell>
            </Row>
            <Row ss:Height="8">
                <Cell ss:MergeAcross="<?= (int) ($columnCount - 1) ?>" ss:StyleID="SpacerCell">
                    <Data ss:Type="String"></Data>
                </Cell>
            </Row>

            <?php if ($blocks === []): ?>
                <Row ss:Height="22">
                    <Cell ss:MergeAcross="<?= (int) ($columnCount - 1) ?>" ss:StyleID="EmptyState">
                        <Data ss:Type="String">No member report data is available for export yet.</Data>
                    </Cell>
                </Row>
            <?php else: ?>
                <Row ss:Height="22">
                    <?php foreach ($blocks as $index => $block): ?>
                        <Cell ss:MergeAcross="3" ss:StyleID="MemberHeader<?= (int) $index ?>">
                            <Data ss:Type="String"><?= e((string) $block['member']['full_name']) ?></Data>
                        </Cell>
                        <Cell ss:StyleID="SpacerCell">
                            <Data ss:Type="String"></Data>
                        </Cell>
                    <?php endforeach; ?>
                </Row>
                <Row ss:Height="20">
                    <?php foreach ($blocks as $index => $block): ?>
                        <Cell ss:StyleID="MemberSubheader<?= (int) $index ?>"><Data ss:Type="String">DATE</Data></Cell>
                        <Cell ss:StyleID="MemberSubheader<?= (int) $index ?>"><Data ss:Type="String">PAID IN</Data></Cell>
                        <Cell ss:StyleID="MemberSubheader<?= (int) $index ?>"><Data ss:Type="String">PAID OUT</Data></Cell>
                        <Cell ss:StyleID="MemberSubheader<?= (int) $index ?>"><Data ss:Type="String">INTEREST</Data></Cell>
                        <Cell ss:StyleID="SpacerCell"><Data ss:Type="String"></Data></Cell>
                    <?php endforeach; ?>
                </Row>

                <?php for ($rowIndex = 0; $rowIndex < $maxRows; $rowIndex++): ?>
                    <Row ss:Height="18">
                        <?php foreach ($blocks as $index => $block): ?>
                            <?php $event = $block['events'][$rowIndex] ?? null; ?>
                            <Cell ss:StyleID="MemberDate<?= (int) $index ?>">
                                <Data ss:Type="String"><?= e($event !== null ? date('d-M-y', strtotime((string) $event['event_date'])) : '') ?></Data>
                            </Cell>
                            <?php if ($event !== null && $event['paid_in'] !== null): ?>
                                <Cell ss:StyleID="MemberValue<?= (int) $index ?>">
                                    <Data ss:Type="Number"><?= e((string) round((float) $event['paid_in'], 2)) ?></Data>
                                </Cell>
                            <?php else: ?>
                                <Cell ss:StyleID="MemberEmpty<?= (int) $index ?>"><Data ss:Type="String"></Data></Cell>
                            <?php endif; ?>
                            <?php if ($event !== null && $event['paid_out'] !== null): ?>
                                <Cell ss:StyleID="MemberValue<?= (int) $index ?>">
                                    <Data ss:Type="Number"><?= e((string) round((float) $event['paid_out'], 2)) ?></Data>
                                </Cell>
                            <?php else: ?>
                                <Cell ss:StyleID="MemberEmpty<?= (int) $index ?>"><Data ss:Type="String"></Data></Cell>
                            <?php endif; ?>
                            <?php if ($event !== null && $event['interest'] !== null): ?>
                                <Cell ss:StyleID="MemberValue<?= (int) $index ?>">
                                    <Data ss:Type="Number"><?= e((string) round((float) $event['interest'], 2)) ?></Data>
                                </Cell>
                            <?php else: ?>
                                <Cell ss:StyleID="MemberEmpty<?= (int) $index ?>"><Data ss:Type="String"></Data></Cell>
                            <?php endif; ?>
                            <Cell ss:StyleID="SpacerCell"><Data ss:Type="String"></Data></Cell>
                        <?php endforeach; ?>
                    </Row>
                <?php endfor; ?>
            <?php endif; ?>
        </Table>
        <WorksheetOptions xmlns="urn:schemas-microsoft-com:office:excel">
            <Selected/>
            <ProtectObjects>False</ProtectObjects>
            <ProtectScenarios>False</ProtectScenarios>
        </WorksheetOptions>
    </Worksheet>
</Workbook>
