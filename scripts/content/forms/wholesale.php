<?php
global $wpdb;
$t = $wpdb->prefix.'fluentform_forms';
$exists = $wpdb->get_var("SELECT id FROM $t WHERE title='Wholesale enquiry'");
if ($exists) { echo "exists $exists\n"; return; }
$n=0;
function f($el,$name,$label,$ph,$req=false,$extra=[],$attrs=[]){ global $n; $n++;
 $titles=['input_text'=>['Text','ff-edit-text','inputText'],'input_email'=>['Email','ff-edit-email','inputText'],'input_number'=>['Numeric Field','ff-edit-numeric','inputText'],'select'=>['Dropdown','ff-edit-dropdown','select'],'textarea'=>['Text Area','ff-edit-textarea','inputTextarea']];
 $tt=$titles[$el];
 $a=array_merge(['type'=>$el==='input_email'?'email':($el==='input_number'?'number':'text'),'name'=>$name,'value'=>'','id'=>'','class'=>'','placeholder'=>$ph],$attrs);
 if($el==='select'){unset($a['type']);} if($el==='textarea'){unset($a['type']);$a['rows']=4;$a['cols']=2;}
 $s=['container_class'=>'','label'=>$label,'label_placement'=>'','help_message'=>'','admin_field_label'=>'','validation_rules'=>['required'=>['value'=>$req,'message'=>'This field is required']],'conditional_logics'=>[]];
 $s=array_merge($s,$extra);
 return ['index'=>$n,'element'=>$el,'attributes'=>$a,'settings'=>$s,'editor_options'=>['title'=>$tt[0],'icon_class'=>$tt[1],'template'=>$tt[2]],'uniqElKey'=>'el_'.(1700000000+$n)];
}
function row($a,$b){ global $n; $n++; $cols=[]; foreach([$a,$b] as $x){$cols[]=['width'=>50,'fields'=>[$x]];}
 return ['index'=>$n,'element'=>'container','attributes'=>[],'settings'=>['container_class'=>'','conditional_logics'=>[]],'editor_options'=>['title'=>'Two Column Container','icon_class'=>'ff-edit-column-2'],'columns'=>$cols,'uniqElKey'=>'el_'.(1700000100+$n)];}
$opts=[]; foreach(['Dental Instruments','General Surgery','By Specialty','Veterinary','Medical','Beauty & Personal Care','Multipurpose'] as $o){$opts[]=['label'=>$o,'value'=>$o,'calc_value'=>'','image'=>''];}
$fields=[
 row(f('input_text','full_name','Full name','Your name',true), f('input_email','business_email','Business email','name@company.com',true)),
 row(f('input_text','company','Company or clinic','Company name',true), f('input_text','phone','Phone','+1 (555) 012-3456')),
 f('select','product_interest','Product interest','',true,['advanced_options'=>$opts,'placeholder'=>'Select a category']),
 f('textarea','details','Quantity and details','Tell us what you need and the quantities',true),
];
$fields[2]['attributes']['placeholder']='Select a category';
$form=['fields'=>$fields,'submitButton'=>['uniqElKey'=>'el_1700000999','element'=>'button','attributes'=>['type'=>'submit','class'=>''],'settings'=>['align'=>'left','button_style'=>'default','container_class'=>'','help_message'=>'','background_color'=>'#0B7A52','button_size'=>'md','color'=>'#ffffff','button_ui'=>['type'=>'default','text'=>'Send enquiry','img_url'=>''],'normal_styles'=>[],'hover_styles'=>[],'current_state'=>'normal_styles'],'editor_options'=>['title'=>'Submit Button']]];
$wpdb->insert($t,['id'=>3, 'title'=>'Wholesale enquiry','status'=>'published','appearance_settings'=>'','form_fields'=>wp_json_encode($form),'has_payment'=>0,'type'=>'form','conditions'=>'','created_by'=>1,'created_at'=>current_time('mysql'),'updated_at'=>current_time('mysql')]);
$id = 3; echo "form $id err:".$wpdb->last_error."\n";
$m=$wpdb->prefix.'fluentform_form_meta';
$wpdb->insert($m,['form_id'=>$id,'meta_key'=>'formSettings','value'=>wp_json_encode(['confirmation'=>['redirectTo'=>'samePage','messageToShow'=>'<p>Thanks, your wholesale enquiry has been received. We will reply shortly.</p>','customPage'=>null,'samePageFormBehavior'=>'hide_form','customUrl'=>null],'restrictions'=>['limitNumberOfEntries'=>['enabled'=>false],'scheduleForm'=>['enabled'=>false],'requireLogin'=>['enabled'=>false],'denyEmptySubmission'=>['enabled'=>false]],'layout'=>['labelPlacement'=>'top','helpMessagePlacement'=>'with_label','errorMessagePlacement'=>'inline','cssClassName'=>'odt-ff']])]);
echo "meta err:".$wpdb->last_error."\n";
