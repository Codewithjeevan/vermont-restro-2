<link rel="stylesheet" href="<?php echo base_url(); ?>assets/dist/css/custom/inventory.css">
<section class="main-content-wrapper">

    <section class="content-header">
        <div class="row">
            <div class="col-sm-12 mb-3 col-md-6">
                <h3 class="top-left-header"><?php echo lang('inventory'); ?> </h3>
            </div>
            <div class="col-sm-12 mb-2 col-md-3">

            </div>
            <div class="col-sm-12 mb-2 col-md-3">
                <strong class="margin_10" id="stockValue"></strong>
            </div>
        </div>
    </section>
 
    <div class="box-wrapper">

        <div class="table-box">
            <!-- /.box-header -->
            <div class="table-responsive">
                <input type="hidden" class="datatable_name" data-filter="yes" data-title="<?php echo lang('inventory'); ?>" data-id_name="datatable">
                <table id="datatable" class="table inventory-stock-table">
                    <thead>
                    <tr>
                        <th class="title" class="ir_w_5"><?php echo lang('sn'); ?></th>
                        <th class="title" class="ir_w_37">
                            <?php echo lang('ingredient'); ?>(<?php echo lang('code'); ?>)</th>
                        <th class="title" class="ir_w_20"><?php echo lang('category'); ?></th>
                        <th class="title stock-quantity"><?= lang('inventory_available_stock') ?> <span class="stock-unit"><?= lang('purchase_unit') ?></span></th>
                        <th class="title stock-quantity"><?= lang('inventory_same_stock') ?> <span class="stock-unit"><?= lang('inventory_other_units') ?></span></th>
                        <th class="title stock-quantity"><?= lang('alert_qty_amount') ?> <span class="stock-unit"><?= lang('purchase_unit') ?></span></th>
                        <th class="title" class="ir_w_20"><?php echo lang('purchase_unit_amount'); ?></th>
                        <th class="title" class="ir_w_20"><?php echo lang('total_amount'); ?></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php
                    $grandTotal = 0;
         
                    if (!empty($inventory) && isset($inventory)):
                        foreach ($inventory as $key => $value):
                            if($value->id):
                                $stock = inventoryStockSummary($value);
                                $unit_price = isset($ingredient_prices[$value->id]) ? $ingredient_prices[$value->id] : (float)$value->purchase_price;
                                $total_amount = $stock['purchase_quantity'] * $unit_price;
                                $grandTotal += $total_amount;

                                $key++;

                                ?>
                                <tr>
                                    <td class="ir_txt_center"><?php echo escape_output($key); ?></td>
                                    <td><?= escape_output($value->name . "(" . $value->code . ")") ?></td>
                                    <td><?php echo escape_output($value->category_name); ?></td>
                                    <td class="stock-quantity<?= $stock['is_low'] ? ' stock-low' : '' ?>" data-order="<?= (float) $stock['purchase_quantity'] ?>"><span class="stock-number"><?= formatStockQuantity($stock['purchase_quantity']) ?></span> <span class="stock-unit"><?= escape_output($stock['purchase_unit']) ?></span></td>
                                    <td class="stock-quantity<?= $stock['is_low'] ? ' stock-low' : '' ?>" data-order="<?= (float) $stock['consumption_quantity'] ?>"><span class="stock-number"><?= formatStockQuantity($stock['consumption_quantity'], 6) ?></span> <span class="stock-unit"><?= escape_output($stock['consumption_unit']) ?></span></td>
                                    <td class="stock-quantity" data-order="<?= (float) $stock['alert_quantity'] ?>"><span class="stock-number"><?= formatStockQuantity($stock['alert_quantity']) ?></span> <span class="stock-unit"><?= escape_output($stock['purchase_unit']) ?></span></td>
                                    <td><?= escape_output(getAmtP($unit_price)) ?></td>
                                    <td style="<?= ($total_amount < 0) ? 'color:red' : '' ?>"><?= escape_output(getAmtP($total_amount)) ?></td>
                                </tr>
                                <?php
                            endif;
                        endforeach;
                    endif;
                    ?>
                    </tbody>

                </table>
                <input type="hidden" value="<?php echo escape_output(getAmtP($grandTotal)); ?>" id="grandTotal" name="grandTotal">
            </div>
            <!-- /.box-body -->
        </div>

    </div>



    <div class="modal fade" id="filterModal" aria-labelledby="exampleModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="exampleModalLabel"><?php echo lang('inventory'); ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close">
                        <i data-feather="x"></i>
                    </button>
                </div>
                <div class="modal-body">
                    <?php echo form_open(base_url() . 'Inventory/index') ?>
                    <div class="row">
                        <input type="hidden" name="<?php echo escape_output($this->security->get_csrf_token_name()); ?>"
                               value="<?php echo escape_output($this->security->get_csrf_hash()); ?>">
                        <input type="hidden" name="hiddentIngredientID" id="hiddentIngredientID"
                               value="<?= isset($ingredient_id) ? $ingredient_id : '' ?>">
                        <div class="col-sm-12 mb-2">
                            <div class="form-group">
                                <select class="form-control select2 category_id ir_w_100" name="category_id" id="category_id">
                                    <option value=""><?php echo lang('category'); ?></option>
                                    <?php foreach ($ingredient_categories as $value) { ?>
                                        <option value="<?php echo escape_output($value->id) ?>" <?php echo set_select('category_id', $value->id); ?>>
                                            <?php echo escape_output($value->category_name) ?></option>
                                    <?php } ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-sm-12 mb-2">
                            <div class="form-group">
                                <select class="form-control select2 ir_w_100" name="ingredient_id" id="ingredient_id">
                                    <option value=""><?php echo lang('ingredient'); ?></option>
                                    <?php foreach ($ingredients as $value) { ?>
                                        <option value="<?php echo escape_output($value->id) ?>" <?php echo set_select('ingredient_id', $value->id); ?>>
                                            <?php echo escape_output($value->name) . "(" . $value->code . ")" ?></option>
                                    <?php } ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-sm-12 mb-2">
                            <div class="form-group">
                                <select class="form-control select2 ir_w_100" name="food_id" id="food_id">
                                    <option value=""><?php echo lang('food_menu'); ?></option>
                                    <?php foreach ($foodMenus as $value) {
                                    if($value->is_variation!=1){
                                        $p_name = '';
                                        if($value->parent_id!='0'){
                                            $p_name = getVariationName($value->parent_id);
                                        }
                                        ?>
                                        <option value="<?php echo escape_output($value->id) ?>" <?php echo set_select('food_id', $value->id); ?>>
                                            <?php echo substr(ucwords(strtolower((isset($p_name) && $p_name?$p_name." ":'').$value->name)), 0, 18) . "(" . $value->code . ")" ?>
                                        </option>
                                    <?php
                                      }
                                    }

                                    ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-sm-12 mb-2">
                            <button type="submit" name="submit" value="submit"
                                    class="btn w-100 bg-blue-btn"><?php echo lang('submit'); ?></button>
                        </div>
                    </div>
                </div>
                <?php echo form_close(); ?>
            </div>
        </div>
    </div>

</section>

<script src="<?php echo base_url(); ?>frequent_changing/js/inventory.js"></script>
<!-- DataTables -->
<script src="<?php echo base_url(); ?>assets/datatable_custom/jquery-3.3.1.js"></script>
<script src="<?php echo base_url(); ?>frequent_changing/js/dataTable/jquery.dataTables.min.js"></script>
<script src="<?php echo base_url(); ?>assets/bower_components/datatables.net-bs/js/dataTables.bootstrap.min.js">
</script>
<script src="<?php echo base_url(); ?>frequent_changing/js/dataTable/dataTables.bootstrap4.min.js"></script>
<script src="<?php echo base_url(); ?>frequent_changing/js/dataTable/dataTables.buttons.min.js"></script>
<script src="<?php echo base_url(); ?>frequent_changing/js/dataTable/buttons.html5.min.js"></script>
<script src="<?php echo base_url(); ?>frequent_changing/js/dataTable/buttons.print.min.js"></script>
<script src="<?php echo base_url(); ?>frequent_changing/js/dataTable/jszip.min.js"></script>
<script src="<?php echo base_url(); ?>frequent_changing/js/dataTable/pdfmake.min.js"></script>
<script src="<?php echo base_url(); ?>frequent_changing/js/dataTable/vfs_fonts.js"></script>
<script src="<?php echo base_url(); ?>frequent_changing/newDesign/js/forTable.js"></script>

<script src="<?php echo base_url(); ?>frequent_changing/js/custom_report.js"></script>