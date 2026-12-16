<?php

// +----------------------------------------------------------------------
// | FrPHP { a friendly PHP Framework } 
// +----------------------------------------------------------------------
// | Copyright (c) 2018-2099 http://www.jizhicms.com All rights reserved.
// +----------------------------------------------------------------------
// | Author: 留恋风 <2581047041@qq.com>
// +----------------------------------------------------------------------
// | Date：2018/05
// +----------------------------------------------------------------------


//安装程序
//error_reporting(0);
//检查是否已安装
if(file_exists('install.lock')){
	exit('很抱歉，程序已安装,如需重新安装请删除install/install.lock');
}

//状态
$errmsg=0;

//相关方法
function check_disable(){
		$string=ini_get("disable_functions");
		if(strpos($string,'opendir')!==false){
			$GLOBALS['errmsg']=1;
			return '<b>关闭中！</b>';
		}else{
			return '开启';
		}
	}
function check_chinese(){
	if(preg_match('/[\x{4e00}-\x{9fa5}]/u', $_SERVER['DOCUMENT_ROOT'])>0){
		$GLOBALS['errmsg']=1;
		return '<b>网站路径中不能含有中文！</b>';
	}else{
		return $_SERVER['DOCUMENT_ROOT'];
	}
}

function check_version(){
    
    if (PHP_VERSION_ID < 80000) {
        $GLOBALS['errmsg']=1;
        return '<b>'.PHP_VERSION.' 不满足，最低要求 PHP 8.0</b>';
    }else{
        return PHP_VERSION;
    }
}
//检查目录是否可写入
function new_is_writeable($file) {
    if (is_dir($file)){
        $dir = $file;
        if ($fp = @fopen("$dir/test.txt", 'w')) {
            @fclose($fp);
            @unlink("$dir/test.txt");
            $writeable = 1;
        } else {
            $writeable = 0;
			$GLOBALS['errmsg']=1;
        }
    } else {
        if ($fp = @fopen($file, 'a+')) {
            @fclose($fp);
            $writeable = 1;
        } else {
            $writeable = 0;
			$GLOBALS['errmsg']=1;
        }
    }
 
    return $writeable;
}

//获取后台文件名
function get_admin_url(){
    $data = file_get_contents("../index.php");
    if(stripos($data,'ADMIN_MODEL')!==false){
        $r = preg_match("/define\('ADMIN_MODEL',[\'|\"](.*?)[\'|\"]\)/",$data,$matches);
        if($r){
            $admins = $matches[1];
        }else{
            $admins = 'admins';
        }
        
    }else{
        $admins = 'admins';
    }
    
    return 'index.php/'.$admins;
}

//获取域名
function GetIP(){ 
  static $ip = '';
  $ip = $_SERVER['REMOTE_ADDR'];
  if(isset($_SERVER['HTTP_CDN_SRC_IP']) && preg_match('/^([0-9]{1,3}\.){3}[0-9]{1,3}$/', $_SERVER['HTTP_CDN_SRC_IP'])) {
    $ip = $_SERVER['HTTP_CDN_SRC_IP'];
  } elseif (isset($_SERVER['HTTP_CLIENT_IP']) && preg_match('/^([0-9]{1,3}\.){3}[0-9]{1,3}$/', $_SERVER['HTTP_CLIENT_IP'])) {
    $ip = $_SERVER['HTTP_CLIENT_IP'];
  } elseif(isset($_SERVER['HTTP_X_FORWARDED_FOR']) AND preg_match_all('#\d{1,3}\.\d{1,3}\.\d{1,3}\.\d{1,3}#s', $_SERVER['HTTP_X_FORWARDED_FOR'], $matches)) {
    foreach ($matches[0] AS $xip) {
      if (!preg_match('#^(10|172\.16|192\.168)\.#', $xip)) {
        $ip = $xip;
        break;
      }
    }
  }
  return $ip;
}
//获取域名
function get_domain(){
	if ( ! empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off')
	{
		$protocol = "https://";
	}
	elseif (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
	{
		$protocol = "https://";
	}
	elseif ( ! empty($_SERVER['HTTP_FROM_HTTPS']) && strtolower($_SERVER['HTTP_FROM_HTTPS']) !== 'off')
	{
		$protocol = "https://";
	}
	elseif ( ! empty($_SERVER['HTTP_FRONT_END_HTTPS']) && strtolower($_SERVER['HTTP_FRONT_END_HTTPS']) !== 'off')
	{
		$protocol = "https://";
	}else if(!empty($_SERVER['HTTP_X_CLIENT_SCHEME']) && $_SERVER['HTTP_X_CLIENT_SCHEME']=='https'){
		$protocol = "https://";
	}else{
		$protocol = "http://";
	}
	if(isset($_SERVER['SERVER_PORT'])) {
		$port = ':' . $_SERVER['SERVER_PORT'];
		if((':80' == $port && 'http://' == $protocol) || (':443' == $port && 'https://' == $protocol)) {
			$port = '';
		}
	}else{
		$port = '';
	}
    if(isset($_SERVER['HTTP_X_FORWARDED_HOST'])) {
        $host = $_SERVER['HTTP_X_FORWARDED_HOST'].$port;
    }else if (isset($_SERVER['HTTP_HOST'])) {
        $host = $_SERVER['HTTP_HOST'].$port;
    }else if(isset($_SERVER['SERVER_NAME'])) {
		$host = $_SERVER['SERVER_NAME'].$port;
	}else if(isset($_SERVER['SERVER_ADDR'])) {
		$host = $_SERVER['SERVER_ADDR'].$port;
    }
    return $protocol.$host;
}
 /**
  * 解析SQL文件为SQL语句数组
  * @param string $path
  * @return array|mixed|string
  */
 function parseSQL($path = '')
 {
  $sql = file_get_contents($path);
  //替换掉15个字符串
  $sql = substr($sql,14);
  $sql = explode("\r\n", $sql);
  //先消除--注释
  $sql = array_filter($sql, function ($data)
  {
   if (empty($data) || preg_match('/^--.*/', $data))
   {
    return false;
   }
   else
   {
    return true;
   }
  });
    $sql = implode('', $sql);
	//删除/**/注释
	$sql = preg_replace('/\/\*.*\*\//', '', $sql);
	return $sql;
  
  
}
//检查是否有模板v1.9.x版本新增 
function checktemplate(){
	$dir = '../static';
	$fileArray=array();
	if (false != ($handle = opendir ( $dir ))) {
		while ( false !== ($file = readdir ( $handle )) ) {
			//去掉"“.”、“..”以及带“.xxx”后缀的文件
			if ($file != "." && $file != ".."  && strpos($file,'.')===false && file_exists($dir.'/'.$file.'/info.php') && is_dir($dir.'/'.$file.'/backup')) {
				$fileArray[]=$file;
			}
		}
		//关闭句柄
		closedir ( $handle );
	}
	$dblist = [];
	foreach($fileArray as $v){
		$dir = '../static/'.$v.'/backup';
		if (false != ($handle = opendir ( $dir ))) {
			$i=0;
			while ( false !== ($file = readdir ( $handle )) ) {
				//去掉"“.”、“..”以及带“.xxx”后缀的文件
				if ($file != "." && $file != ".."&& (strpos($file,".php")!==false) && (strpos($file,'_v')===false)) {
					$dblist[$i]=$file;
					$i++;
				}
			}
			//关闭句柄
			closedir ( $handle );
		}
		
	}
	
	
	return $dblist;
} 
//检查安装进度
$act = isset($_GET['act'])?$_GET['act']:'';
switch($act){
	case 'step1':
		$tpl = include('tpl/step1.jizhi');
	break;
	case 'step2':
		//检测是否有备份数据库
		//读取备份数据库
		$dir = '../backup';
		$fileArray=array();
		if (false != ($handle = opendir ( $dir ))) {
			$i=0;
			while ( false !== ($file = readdir ( $handle )) ) {
				//去掉"“.”、“..”以及带“.xxx”后缀的文件
				if ($file != "." && $file != ".."&& (strpos($file,".php")!==false) && (strpos($file,'_v')===false)) {
					$fileArray[$i]=$file;
					$i++;
				}
			}
			//关闭句柄
			closedir ( $handle );
		}
		
		$dblists = $fileArray;
		$dblists2 = checktemplate();
		if(count($dblists2)){
			$dblists = array_merge($dblists,$dblists2);
		}
		
		$admin_url = get_admin_url();
		$tpl = include('tpl/step2.jizhi');
	break;
	case 'step3':
		
		try{
			$pdo = new PDO("mysql:host=".$_POST['host'].";port=".$_POST['port'].";dbname=".$_POST['name'],$_POST['user'], $_POST['password']); 
			//更新db.config.php
			$config['db']['host'] = $_POST['host'];
			$config['db']['dbname'] = $_POST['name'];
			$config['db']['username'] = $_POST['user'];
			$config['db']['password'] = $_POST['password'];
			$config['db']['prefix'] = $_POST['prefix'];
			$config['db']['port'] = $_POST['port'];
			
			$config['redis'] = array(
				'SAVE_HANDLE' => 'Redis',
				'HOST' => '127.0.0.1',
				'PORT' => 6379,
				'AUTH' => null,
				'TIMEOUT' => 0,
				'RESERVED' => null,
				'RETRY_INTERVAL' => 100,
				'RECONNECT' => false,
				'EXPIRE'=>1800
			);
			$config['APP_DEBUG'] = true;
			
			$ress = file_put_contents('../conf/config.php', '<?php return ' . var_export($config, true) . '; ?>');
			
			
			
		}catch(PDOException $e){
			echo '<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd"><html xmlns="http://www.w3.org/1999/xhtml"><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8" /></head><body><script type=text/javascript>alert("数据库连接失败！");javascript:history.go(-1);</script></body></html>';
		}
		$db = $_POST['go_backup']==1 ? $_POST['backup_db'] : '';
	
		
		$admin_url = get_admin_url();
	
		
		//传入管理员信息
		$admin_name = $_POST['admin_name'];
		$admin_pass = $_POST['admin_pass'];
		$tpl = include('tpl/step3.jizhi');
	break;
	case 'step4':
		$tpl = include('tpl/step4.jizhi');
	break;
	case 'step5':
		$admin_url = get_domain().'/'.get_admin_url();
		//生成安装锁定文件
		$res = file_put_contents('install.lock','');
		$tpl = include('tpl/step5.jizhi');
	break;
	case 'install_testdb':
		$start= ((int)$_POST['start']==0)?1:$_POST['start'];
		$to=((int)$_POST['to']==0)?1:$_POST['to'];	
		$config = include('../conf/config.php');
		$db = new PDO("mysql:host=".$config['db']['host'].";port=".$config['db']['port'].";dbname=".$config['db']['dbname'],$config['db']['username'], $config['db']['password']);
		$sql = file_get_contents('test.php');
		$sql = str_replace('jz_',$config['db']['prefix'],$sql);
		$count=100;
		$sql = substr($sql,14);
		$sql.="UPDATE `jz_level` SET `name`='".$_POST['admin_name']."',`pass`='".md5(md5($_POST['admin_pass']).'YF')."' , `regtime` = '".time()."' , `logintime` = ".time()."   WHERE id=1";
		$db->query("set names utf8mb4");
		$db->exec($sql);
		echo json_encode(array('count'=>$count,"start"=>0,"to"=>$count));
		exit;
	break;
	case 'go_install':
		$start= ((int)$_POST['start']==0)?1:$_POST['start'];
		$to=((int)$_POST['to']==0)?1:$_POST['to'];	
		$config = include('../conf/config.php');
		if($_GET['db']==''){
			$sql = file_get_contents('db.php');
			$sql.="UPDATE `jz_level` SET `name`='".$_POST['admin_name']."',`pass`='".md5(md5($_POST['admin_pass']).'YF')."' , `regtime` = '".time()."' , `logintime` = ".time()."   WHERE id=1";
			$sql = substr($sql,14);
			$sql = str_replace('jz_',$config['db']['prefix'],$sql);
			$count=100;
			$db = new PDO("mysql:host=".$config['db']['host'].";port=".$config['db']['port'].";dbname=".$config['db']['dbname'],$config['db']['username'], $config['db']['password']);
			
			$db->query("set names utf8mb4");
			$r = $db->exec($sql);
			echo json_encode(array('count'=>$count,"start"=>0,"to"=>$count,'code'=>0));
			exit;
		}else{
			$db = new PDO("mysql:host=".$config['db']['host'].";port=".$config['db']['port'].";dbname=".$config['db']['dbname'],$config['db']['username'], $config['db']['password']);
			
			$db->query("set names utf8mb4");
			//$sql = file_get_contents('../backup/'.$_GET['db']);
			$path = $_GET['db'];
			$filename_arr = explode('.php',$path);
			$filename = $filename_arr[0];
			
			//读取备份数据库
			$dir = '../backup';
			$fileArray=array();
			$fileArray[] = $dir.'/'.$filename.'.php';
			for($i=1;file_exists($dir.'/'.$filename.'_v'.$i.'.php')===true;$i++){
			   $fileArray[]=$dir.'/'.$filename.'_v'.$i.'.php';
			}
			
		    foreach($fileArray as $path){
			   $sql = parseSQL($path);
			   try{
				    $n = $db->exec($sql);
					if(!$n){
						$msg = $db->errorInfo();
						if($msg[2]){
							echo json_encode(array('code'=>1,'msg'=>'数据库错误：' . $msg[2] . end($sql)));exit;
						} 
					}
			   
				
			   }catch (PDOException $e){
			   		echo json_encode(array('code'=>1,'msg'=>$e->getMessage()));
			   		exit;
			   }
			   
		    }
			if($_POST['admin_pass']!='' && $_POST['admin_name']!=''){
				$sql="UPDATE `jz_level` SET `name`='".$_POST['admin_name']."',`pass`='".md5(md5($_POST['admin_pass']).'YF')."' , `regtime` = '".time()."' , `logintime` = ".time()."   WHERE id=1";
				$sql = str_replace('jz_',$config['db']['prefix'],$sql);
				$db->exec($sql);
			}

		    echo json_encode(array('count'=>100,"start"=>0,"to"=>100,'code'=>0));
			exit;
 
		}
		
	
	break;
	case 'testdb':
		$host = trim($_POST['host']);
		$port = trim($_POST['port']) === '' ? '3306' : trim($_POST['port']);
		$name = trim($_POST['name']);
		$user = trim($_POST['user']);
		$pass = $_POST['password'];

		if ($name === '') {
			echo json_encode(['code'=>1,'msg'=>'请填写数据库名称！']);
			exit;
		}
		//库名只允许字母、数字、下划线、短横线，避免拼接SQL出现语法错误或注入
		if (!preg_match('/^[A-Za-z0-9_\-]+$/', $name)) {
			echo json_encode(['code'=>1,'msg'=>'数据库名称只能包含字母、数字、下划线或短横线！']);
			exit;
		}

		$opts = array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION);
		$db = null;

		//1、先直连目标库：库已存在且账号可用即视为通过（虚拟主机/云数据库的库通常已由面板创建好）
		try{
			$db = new PDO("mysql:host=".$host.";port=".$port.";dbname=".$name, $user, $pass, $opts);
			$db->query("set names utf8mb4");
			echo json_encode(['code'=>0,'msg'=>'success']);
			exit;
		}catch(PDOException $e){
			$errno = isset($e->errorInfo[1]) ? (int)$e->errorInfo[1] : 0;
			//1049 = Unknown database，说明只是库还没建，继续走下面的建库流程
			if ($errno !== 1049) {
				if ($errno === 1045) {
					$msg = '数据库账号或密码错误！';
				} elseif ($errno === 1044) {
					$msg = '该数据库账号没有访问此数据库的权限！';
				} elseif (in_array($errno, array(2002, 2003, 2005, 2006))) {
					$msg = '无法连接数据库主机，请检查主机地址、端口及远程访问白名单！';
				} else {
					$msg = '数据库连接失败，请检查数据库配置！';
				}
				echo json_encode(['code'=>1,'msg'=>$msg]);
				exit;
			}
		}

		//2、库不存在时尝试创建（CREATE DATABASE 成功返回1行受影响，已存在返回0行，不能用返回值真假判断成败）
		try{
			$db = new PDO("mysql:host=".$host.";port=".$port, $user, $pass, $opts);
			$db->exec("CREATE DATABASE IF NOT EXISTS `".$name."` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
			//建库后重新连接目标库验证真实可用
			$db = new PDO("mysql:host=".$host.";port=".$port.";dbname=".$name, $user, $pass, $opts);
			$db->query("set names utf8mb4");
			echo json_encode(['code'=>0,'msg'=>'success']);
			exit;
		}catch(PDOException $e){
			$errno = isset($e->errorInfo[1]) ? (int)$e->errorInfo[1] : 0;
			if (in_array($errno, array(1044, 1045, 1142))) {
				$msg = '数据库“'.$name.'”不存在，且当前账号没有建库权限，请先在主机面板中手动创建该数据库后再试！';
			} elseif (in_array($errno, array(2002, 2003, 2005, 2006))) {
				$msg = '无法连接数据库主机，请检查主机地址、端口及远程访问白名单！';
			} else {
				$msg = '数据库创建失败：'.$e->getMessage();
			}
			echo json_encode(['code'=>1,'msg'=>$msg]);
			exit;
		}

	break;
	default:
	$tpl = include('tpl/index.jizhi');
	break;
}















