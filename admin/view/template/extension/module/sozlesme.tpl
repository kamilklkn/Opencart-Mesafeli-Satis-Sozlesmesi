<?php echo $header; ?><?php echo $column_left; ?>
<div id="content">
  <div class="page-header">
    <div class="container-fluid">
      <div class="pull-right">
        <button type="submit" form="form-module" data-toggle="tooltip" title="<?php echo $button_save; ?>" class="btn btn-primary"><i class="fa fa-save"></i></button>
        <a href="<?php echo $cancel; ?>" data-toggle="tooltip" title="<?php echo $button_cancel; ?>" class="btn btn-default"><i class="fa fa-reply"></i></a></div>
      <h1><?php echo $heading_title; ?></h1>
      <ul class="breadcrumb">
        <?php foreach ($breadcrumbs as $breadcrumb) { ?>
        <li><a href="<?php echo $breadcrumb['href']; ?>"><?php echo $breadcrumb['text']; ?></a></li>
        <?php } ?>
      </ul>
    </div>
  </div>
  <div class="container-fluid">
    <?php if ($error_warning) { ?>
    <div class="alert alert-danger alert-dismissible"><i class="fa fa-exclamation-circle"></i> <?php echo $error_warning; ?>
      <button type="button" class="close" data-dismiss="alert">&times;</button>
    </div>
    <?php } ?>
    <div class="panel panel-default">
      <div class="panel-heading">
        <h3 class="panel-title"><i class="fa fa-pencil"></i> <?php echo $text_edit; ?></h3>
      </div>
      <div class="panel-body">
        <form action="<?php echo $action; ?>" method="post" enctype="multipart/form-data" id="form-module" class="form-horizontal">
          <div class="form-group">
            <label class="col-sm-2 control-label" for="input-status"><?php echo $entry_status; ?></label>
            <div class="col-sm-10">
              <select name="<?php echo $prefix; ?>_status" id="input-status" class="form-control">
                <option value="1"<?php if ($status) { ?> selected="selected"<?php } ?>><?php echo $text_enabled; ?></option>
                <option value="0"<?php if (!$status) { ?> selected="selected"<?php } ?>><?php echo $text_disabled; ?></option>
              </select>
              <span class="help-block"><?php echo $help_status; ?></span>
            </div>
          </div>
          <div class="form-group">
            <label class="col-sm-2 control-label" for="input-display"><?php echo $entry_display; ?></label>
            <div class="col-sm-10">
              <select name="<?php echo $prefix; ?>_display" id="input-display" class="form-control">
                <option value="modal"><?php echo $text_modal; ?></option>
                <option value="inline"<?php if ($display == 'inline') { ?> selected="selected"<?php } ?>><?php echo $text_inline; ?></option>
              </select>
            </div>
          </div>
          <div class="form-group">
            <label class="col-sm-2 control-label" for="input-company-number"><?php echo $entry_company_number; ?></label>
            <div class="col-sm-10">
              <input type="text" name="<?php echo $prefix; ?>_company_number" value="<?php echo $company_number; ?>" id="input-company-number" class="form-control" />
              <span class="help-block"><?php echo $help_company_number; ?></span>
            </div>
          </div>
          <div class="form-group">
            <label class="col-sm-2 control-label" for="input-return-carrier"><?php echo $entry_return_carrier; ?></label>
            <div class="col-sm-10">
              <input type="text" name="<?php echo $prefix; ?>_return_carrier" value="<?php echo $return_carrier; ?>" id="input-return-carrier" class="form-control" />
              <span class="help-block"><?php echo $help_return_carrier; ?></span>
            </div>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
<?php echo $footer; ?>
