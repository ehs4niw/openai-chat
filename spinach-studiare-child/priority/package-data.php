<?php
defined('ABSPATH') || exit;
// Display the current catalogue only. Entitlements remain with the order snapshot.
$groups=['courses'=>sn_package_course_ids($course),'resources'=>sn244_bundle_members($course)];
$courses=$resources=$subjects=$instructors=$seen=[];
$minutes=$sessions=$files=$tests=0;
foreach($groups as $group=>$ids){
    foreach($ids as $member){
        if(isset($seen[$member]) || get_post_status($member)!=='publish' || post_password_required($member)) continue;
        $item=wc_get_product($member);
        if(!$item || !$item->is_visible()) continue;
        $seen[$member]=true;
        if($group==='resources'){
            $resources[]=$item;
            continue;
        }
        if(sn_catalog_kind($member)!=='course') continue;
        $rows=spinach_catalog_lessons($item);
        $length=0;
        foreach($rows as $row){
            $length+=max(0,(int)($row['duration']??0));
            $files+=(int)!empty($row['resource'])+count(spinach_catalog_lines($row['resources']??''));
            foreach(['exam','stage_exam'] as $field)$tests+=(int)!empty($row[$field]);
        }
        $sessions+=count($rows);
        $minutes+=$length;
        if($name=trim((string)$item->get_meta('_sn_catalog_teacher'))) $instructors[$name]=1;
        if($topic=trim((string)$item->get_meta('_sn_catalog_subject'))) $subjects[$topic]=1;
        $courses[]=[$item,count($rows),$length];
    }
}
$audience=$course->get_meta('_sn27_package_0');
$gift=$gift?:$course->get_meta('_sn27_package_2');
$time_label=static function($n)use($fa){
    return ($n>=60?$fa(intdiv($n,60)).' ساعت ':'').($n%60?$fa($n%60).' دقیقه':'');
};
$info=[
 ['layers','تعداد دوره‌ها',$fa(count($courses)).' دوره'],
 ['users','تعداد مدرسان',$instructors?$fa(count($instructors)).' نفر':''],
 ['video','تعداد جلسات',$fa($sessions).' جلسه'],
 ['clock','زمان آموزش',$time_label($minutes)],
 ['file-text','جزوه همراه',$files?$fa($files).' جزوه':''],
 ['list-checks','آزمون',$tests?$fa($tests).' آزمون':'']
];
