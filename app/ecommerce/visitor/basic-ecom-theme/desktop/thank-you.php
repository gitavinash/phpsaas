<?php

    require_once 'header.php';

    if(isset($id)) {

        $transaction_id=base64_decode($id);
        
        if($checkOrder=mysqli_query($connection, "SELECT transaction_order_id as order_id, transaction_method, order_product_id, order_total_price, order_product_qty, profile_mobile as mobile, profile_email, profile_first_name, profile_last_name, profile_display_name, city_name, state_name, country_name, address_name, address_house_no, address_area, address_landmark, address_pin_code FROM isw_transaction INNER JOIN isw_profile ON transaction_user_id=profile_user_id INNER JOIN isw_order ON transaction_order_id=order_id INNER JOIN isw_address ON address_id=order_address_id INNER JOIN isw_city ON city_id=address_city_id INNER JOIN isw_state ON state_id=address_state_id INNER JOIN isw_country ON country_id=address_country_id WHERE transaction_id='{$transaction_id}' AND transaction_site_id=".APP_SITE_ID)) {
            
            if(mysqli_num_rows($checkOrder)!=0) {

                extract(mysqli_fetch_assoc($checkOrder));
                
                switch($order_product_id) {

                    case 1 :
                        $productName='Immunity Vitals';
                        break;

                    case 2 :
                        $productName='Tar Free';
                        break;

                    case 3 :
                        $productName='Gyno Vitals';
                        break;

                    case 4 :
                        $productName='V Liver Vitals';
                        break;

                    default :
                        $productName='Combile Product';
                        break;

                }

                mysqli_query($connection, "START TRANSACTION");

                $updateTransaction=mysqli_query($connection, "UPDATE ".TABLE_PREFIX."transaction SET transaction_status=1 WHERE transaction_order_id='{$order_id}'");

                if($updateTransaction) {

                    
                    mysqli_query($connection, "COMMIT");
                    
                    if($transaction_method=='online') {

                        $updateOrder=mysqli_query($connection, "UPDATE ".TABLE_PREFIX."order SET order_status=1 WHERE order_id='{$order_id}'");

                    }

                    /** Update cart table */

                    if(!mysqli_query($connection, "UPDATE ".TABLE_PREFIX."cart SET cart_status=1 WHERE cart_session_id='".SESSION_ID."'")) { ?>

                        <section class='continue-shopping' >
                            <h1>Error<span>Something is wrong while updating cart.</span></h1>
                            <a href="/" class="btn btn-success" >Continue Shopping</a>
                        </section>

                    <?php

                    echo mysqli_error($connection);

                    } else {
                        
                        /** Send SMS */

                        if (file_exists(APP_SMS_TEMPLATE.'order/cod.php')) {
                            require_once APP_SMS_TEMPLATE.'order/cod.php';
                        }

                        /** Send Email */
                        
                        if (defined('MODULES') && file_exists(MODULES . 'orderEmail.php')) {
                            require_once MODULES . 'orderEmail.php';
                            sendNewOrderEmails($connection, $order_id);
                        } elseif (file_exists(APP_EMAIL_TEMPLATE.'order/cod.php')) {
                            require_once APP_EMAIL_TEMPLATE.'order/cod.php';
                        }
                        
                        ?>
                    
                        <section class='continue-shopping' >
                            <h1>Thank You<span>Your order number <strong>OD<?php echo $order_id; ?></strong> is successfully received. You may get a confirmation call in a while.</span></h1>
                            <a href="/" class="btn btn-success" >Continue Shopping</a>
                        </section>
                        <?php
                        
                    }

                } else {

                    mysqli_query($connection, "ROLLBACK");

                }

            } else { ?>

                <section class='continue-shopping' >
                    <h1>Error<span>Something is wrong while generate a order request.</span></h1>
                    <a href="/" class="btn btn-success" >Continue Shopping</a>
                </section>

            <?php
            }
            
        } else {

            mysqli_errno($connection);
            exit();

        }
        
    }

	require_once 'footer.php';

?>