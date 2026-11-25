<link rel="stylesheet" href="<?php echo base_url(); ?>assets/dist/css/custom/inventory.css">
<link rel="stylesheet" href="<?php echo base_url(); ?>assets/dist/css/custom/foodMenuSales.css">

<section class="main-content-wrapper">

    <section class="content-header">
        <div>
            <h3 class="top-left-header text-left"><?php echo lang('alert'); ?> <?php echo lang('inventory'); ?> </h3>
            <input type="hidden" class="datatable_name" data-title="<?php echo lang('alert'); ?> <?php echo lang('inventory'); ?>" data-id_name="datatable">
        </div>
        <div class="row">
            <div class="col-md-1">
                <a href="<?= base_url() . 'Inventory/index' ?>"
                    class="btn bg-blue-btn btn_list m-right"><strong><?php echo lang('back'); ?></strong></a>
            </div>
            <div class="hidden-lg"><span class="ir_f_c">&nbsp;</span></div>
        </div>

    </section>

    <div class="box-wrapper">
            <!-- general form elements -->
            <div class="table-box">
                <!-- /.box-header -->
                <div class="table-responsive">
                    <table id="datatable" class="table table-striped inventory-stock-table">
                        <thead>
                            <tr>
                                <th class="title" class="ir_w_5"><?php echo lang('sn'); ?></th>
                                <th class="title" class="ir_w_37">
                                    <?php echo lang('ingredient'); ?>(<?php echo lang('code'); ?>)</th>
                                <th class="title" class="ir_w_20"><?php echo lang('category'); ?></th>
                                <th class="title stock-quantity"><?= lang('inventory_available_stock') ?> <span class="stock-unit"><?= lang('purchase_unit') ?></span></th>
                                <th class="title stock-quantity"><?= lang('inventory_same_stock') ?> <span class="stock-unit"><?= lang('inventory_other_units') ?></span></th>
                                <th class="title stock-quantity"><?= lang('alert_qty_amount') ?> <span class="stock-unit"><?= lang('purchase_unit') ?></span></th>
                            </tr>
                        </thead>
                        <tbody>

                            <?php
                        $i = 1;
                        if (!empty($inventory) && isset($inventory)):
                            foreach ($inventory as $key => $value):
                            if($value->id):
                                $stock = inventoryStockSummary($value);
                                if ($stock['is_low']):
                                    $key++;
                                    ?>
                            <tr>
                                <td class="ir_txt_center"><?php echo escape_output($i); ?></td>
                                <td><?= escape_output($value->name . "(" . $value->code . ")") ?></td>
                                <td><?php echo escape_output($value->category_name); ?></td>
                                <td class="stock-quantity<?= $stock['is_low'] ? ' stock-low' : '' ?>" data-order="<?= (float) $stock['purchase_quantity'] ?>"><span class="stock-number"><?= formatStockQuantity($stock['purchase_quantity']) ?></span> <span class="stock-unit"><?= escape_output($stock['purchase_unit']) ?></span></td>
                                <td class="stock-quantity<?= $stock['is_low'] ? ' stock-low' : '' ?>" data-order="<?= (float) $stock['consumption_quantity'] ?>"><span class="stock-number"><?= formatStockQuantity($stock['consumption_quantity'], 6) ?></span> <span class="stock-unit"><?= escape_output($stock['consumption_unit']) ?></span></td>
                                <td class="stock-quantity" data-order="<?= (float) $stock['alert_quantity'] ?>"><span class="stock-number"><?= formatStockQuantity($stock['alert_quantity']) ?></span> <span class="stock-unit"><?= escape_output($stock['purchase_unit']) ?></span></td>
                            </tr>
                            <?php
                                    $i++;
                                endif;
                                endif;
                            endforeach;
                        endif;
                        ?>
                        </tbody>
                    </table>
                </div>
                <!-- /.box-body -->
            </div>
    </div>
 
</section>
<script src="<?php echo base_url(); ?>frequent_changing/js/inventory_alert.js"></script>
<!-- DataTables -->
<script src="<?php echo base_url(); ?>assets/datatable_custom/jquery-3.3.1.js"></script>
<script src="<?php echo base_url(); ?>frequent_changing/js/dataTable/jquery.dataTables.min.js"></script>
<script src="<?php echo base_url(); ?>assets/datatable_custom/dataTables.buttons.min.js"></script>
<script src="<?php echo base_url(); ?>assets/datatable_custom/buttons.flash.min.js"></script>
<script src="<?php echo base_url(); ?>frequent_changing/js/dataTable/dataTables.bootstrap4.min.js"></script>
<script src="<?php echo base_url(); ?>assets/datatable_custom/jszip.min.js"></script>
<script src="<?php echo base_url(); ?>assets/datatable_custom/pdfmake.min.js"></script>
<script src="<?php echo base_url(); ?>assets/datatable_custom/vfs_fonts.js"></script>
<script src="<?php echo base_url(); ?>assets/datatable_custom/buttons.html5.min.js"></script>
<script src="<?php echo base_url(); ?>assets/datatable_custom/buttons.print.min.js"></script>
<script src="<?php echo base_url(); ?>frequent_changing/newDesign/js/forTable.js"></script>

<script src="<?php echo base_url(); ?>frequent_changing/js/custom_report.js"></script>