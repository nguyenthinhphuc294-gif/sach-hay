<?php
declare(strict_types=1);

// Read-only presentation data. Never insert these records into the store.
return (static function (): array {
    $now = new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh'));
    $methods = ['COD'=>'codRevenue', 'BANK_TRANSFER'=>'bankRevenue', 'STORE_PICKUP'=>'storeRevenue'];
    $stats = array_fill_keys(['pending','total','completedCount','revenue','pendingRevenue',...array_values($methods)], 0);
    $demoOrders = $revenueDaily = $revenueOrders = [];
    $names = ['Minh Anh','Gia Huy','Thanh Trúc','Hoàng Nam','Bảo Ngọc','Thảo Vy','Khánh Linh','Đức Minh'];
    for ($day = 0; $day < 30; $day++) {
        $date = $now->modify("-$day days");
        $count = [4,3,4,2,3,4,3,2,2,3][$day % 10];
        $sum = 0;
        for ($i = 0; $i < $count; $i++) {
            $n = ++$stats['total'];
            $status = [1=>'pending',2=>'pending',3=>'confirmed',4=>'processing',5=>'shipping',6=>'shipping'][$n]
                ?? ($n % 17 === 0 ? 'cancelled' : 'completed');
            $method = ['COD','BANK_TRANSFER','STORE_PICKUP','BANK_TRANSFER','COD'][$n % 5];
            $total = (79 + (($n * 137 + $day * 47) % 389)) * 1000;
            $minute = $day ? 1250 : (int)$now->format('G') * 60 + (int)$now->format('i');
            $time = $date->setTime(0,0)->modify('+'.(int)($minute * ($count - $i) / $count).' minutes');
            $created = $time->format('Y-m-d H:i:s');
            $order = ['orderCode'=>sprintf('DEMO-%03d',91-$n),'customerName'=>$names[$n % count($names)],
                      'total'=>$total,'status'=>$status,'created_at'=>$created];
            $titles = ['Nhà Giả Kim','Thám Tử Lừng Danh Conan','Doraemon','One Piece','Naruto','Dragon Ball','Slam Dunk'];
            $order += [
                'paymentMethod'=>$method, 'paymentStatus'=>$status === 'completed' ? 'paid' : 'pending',
                'phone'=>sprintf('09xx xxx %03d',91-$n),
                'province'=>['Đồng Nai','TP. Hồ Chí Minh','Hà Nội','Đà Nẵng'][$n % 4],
                'items'=>[['title'=>$titles[$n % 7], 'quantity'=>1 + intdiv($total, 120000)]],
            ];
            $demoOrders[] = $order;
            $revenueOrders[] = ['order_code'=>$order['orderCode'],'created_at'=>$created,'total'=>$total,
                'payment_method'=>$method,'payment_status'=>$status === 'completed' ? 'paid' : 'pending',
                'payload'=>json_encode(['order'=>$order],JSON_THROW_ON_ERROR)];
            if ($status === 'completed') {
                ++$stats['completedCount'];
                $stats[$methods[$method]] += $total;
                $stats['revenue'] += $total;
                $sum += $total;
            } elseif ($status !== 'cancelled') {
                $stats['pendingRevenue'] += $total;
                if ($status === 'pending') ++$stats['pending'];
            }
        }
        $revenueDaily[] = ['day'=>$date->format('Y-m-d'),'orderCount'=>$count,'revenue'=>$sum];
    }
    return compact('stats','demoOrders','revenueOrders','revenueDaily');
})();
