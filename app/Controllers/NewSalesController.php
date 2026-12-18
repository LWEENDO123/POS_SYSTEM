<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\CartModel;
use App\Models\CategoryModel;
use App\Models\PaymentModel;
use App\Models\ProductModel;
use App\Models\SaleItemModel;
use App\Models\SaleModel;
use App\Models\PaymentTransaction;
use App\Models\ReceiptModel;






class NewSalesController extends BaseController
{

    
//the entry function that Displays the homepage
public function showNewSale()
{

$this->trace('showNewSale', 'ENTER | new sale page');

    
    //we intitialise the session
    $session=session();

    //we check  the session of the user does the user have valid login session
    if(!session()->get('logged_in')){
        //if user has no session or session is expired or invalid return the message
        return redirect()->to('/userlogin')->with('error','invalid sessesion or session expired');
    }
    //the User variable get the usernme of the user whose current logged in in the session
    $user=session()->get('username');

    

    /*we also get the cart this is esstial it allows us to remember the informtion inside the crt if they have not yet being processed
    meaning if i move between pages the cart can still be accessed when i come back to the page
    */
    $cart=session()->get('cart')??[];
    
   

   //set the total to zero
    $total=0;

   //loop through the items inside the cart
   foreach($cart as $item){

        //add the total of the variable with the cart total in the session
        $total += $item['total'];
    }

    //we set the total  in the session with our total variable
    session()->set('total',$total);

   

    //we call the model product model 
    $productModel = new ProductModel();

    //we create the variable products and call the function getProductsWithCategory limit the products to 50
    $products = $productModel->getProductsWithCategory(50);

   

   
   
    /*this calls the function PendingSale info which check if the sale id is present in the session 
    if not present we return an erro if found we query the sale to get the sale status
    */
    $pending = $this->pendingSaleInfo();
    // we return the required variables inside data which are used in the frontend
    $data=[
        'user'=>$user,//get username in the session eg whose currently loged_in
        'product'=>$products,//send the products 
        'total'=>$total,//the total of the session
        'cart'=>$cart,//the cart
        'pending_sale'=>$pending['pending'],//return sale status
        'pending_sale_id'=>$pending['sale_id']//return sale_id
    ];

    
    

    

   //return Data variable to model/newsales
    return view('Dashboard/newsales',$data);
}


    

    public function displayProducts()
    {
    $this->trace('displayProducts', 'ENTER | product display/filter');
        
        //we check  the session of the user does the user have valid login session
        if (!session()->get('logged_in')) {
            //if user has no session or session is expired or invalid return the message
            return redirect()->to('/userlogin')->with('error', 'invalid session or session expired');
        }

       //the category variable gets the input from the category nav bar 
        $category = $this->request->getGet('category');

       //we call the product model
        $productModel = new ProductModel();

       
        
        //we check if the input catergory is empty or the input inside is equals to the string all
        if (empty($category) || strtolower($category) === 'all') {

            //we call the function that displays all the products
            $products = $productModel->getProductsWithCategory(50);
        } else {

            //if category is provided we call the function that displays the data based of the category
            $products = $productModel->getProductsByCategory($category, 50);
        }

        //we get the session cart
        $cart = session()->get('cart') ?? [];

     
        //we get the total in the session
        $total = session()->get('total') ?? 0;

        
        //we get the username in the session
        $user = session()->get('username');

      
        /*this calls the function PendingSale info which check if the sale id is present in the session 
        if not present we return an erro if found we query the sale to get the sale status
        */
        $pending = $this->pendingSaleInfo();
        
        return view('Dashboard/newsales', [
            'user'     => $user,
            'product'  => $products,
            'cart'     => $cart,
            'total'    => $total,
            'category' => $category,
            'pending_sale'    => $pending['pending'],
            'pending_sale_id' => $pending['sale_id'],
        ]);
    }

    public function searchProducts()
    {  
$this->trace('searchProducts', 'ENTER | product search');
   
    
    $session=session();

     //we check  the session of the user does the user have valid login session
        if (!session()->get('logged_in')) {
            //if user has no session or session is expired or invalid return the message
            return redirect()->to('/userlogin')->with('error', 'invalid session or session expired');
        }
    

   
    //we get the user search input 
    $search=$this->request->getGet('search');
  
    //we call the product model
    $productModel = new ProductModel();
    
    //build a query that finds the product search we call out the function searchProductByName and limit the search to 50
    $productQuery = $productModel->searchProductsByName($search, 50);
    

   //if the product search is empty return the erro that tells the user to enter infomation 
    if(empty($search)){
        
        return redirect()->to('/newsales')->with('error','please enter your search eg coke...');
    }
    
    
    $products = $productQuery;

     //if product search  in the database is not found return erro product not found
    if(!$products){
    
        return redirect()->to('/newsales')->with('error','searched product not found');
    }
    
    // get cart,total and user from the session
    $cart=session()->get('cart') ?? [];
    
    $total=session()->get('total') ?? 0;

    $user=session()->get('username');

    
    /*this calls the function PendingSale info which check if the sale id is present in the session 
        if not present we return an erro if found we query the sale to get the sale status
    */
    $pending = $this->pendingSaleInfo();

    return view('Dashboard/newsales',[
        'cart'=>$cart,
        'user'=>$user,
        'total'=>$total,
        'product'=>$products,
        'search'=>$search,
        'pending_sale'=>$pending['pending'],
        'pending_sale_id'=>$pending['sale_id']
    ]);

    }

    
    public function addToCart()
    {
$this->trace('addToCart', 'ENTER | add item to cart');
   
    //we check  the session of the user does the user have valid login session
        if (!session()->get('logged_in')) {
            //if user has no session or session is expired or invalid return the message
            return redirect()->to('/userlogin')->with('error', 'invalid session or session expired');
        }

    //calls the function that chech for the sale_id and sale status if not found return erro if found and status is pending

    if ($this->hasPendingSale()) {
        //return with erro that informs the user to complete there pending transaction or cancel it
        return redirect()->to('/newsales')->with('error', 'Complete or cancel the pending payment before changing the cart.');
    }

    //get product_id from user input 
    $productId = $this->request->getPost('product_id');
    //get entered qty from user input
    $qty        = $this->request->getPost('qty');

    //if qty is not provided return it back to default 1
    if(!$qty){
        $qty = 1;
    }
    //convert the qty from string to int
    $qty = (int)$qty;
   
    //if qty is less than 1 return erro because we can never have less 1 products  
    if($qty < 1){

        return redirect()->back()->with('error','qty can not be less than 1');

    }

    //call out the product model
    $productModel = new ProductModel();
    
    //call out the function that gets product with category using the product id
    $product = $productModel->getProductWithCategory($productId); 
    $this->trace('addToCart', 'PRODUCT LOOKUP | product_id={product_id} found={found}', [
        'product_id' => $productId,
        'found'      => $product ? 'yes' : 'no',
    ]);
    //if product not found return with error
    if(!$product){
        return redirect()->back()->with('error','product id not found');
    }

    //convert stock quantity from string to int
    $stock_quantity = (int)$product['stock_quantity'];
    
    //compare if entered quantity is less than the current stock quantity in the database
    if($qty > $stock_quantity){
        
        return redirect()->back()->with('error','insufficient stock');
    }

    //we get the session cart
    $cart = session()->get('cart') ?? [];

    //set a boolen condition
    $item_exists = false;

    //go through the items in the cart
    foreach ($cart as &$item) {

        //check if product id in the cart is equal to the input product_id
        if ($item['product_id'] ==  $productId) {

           //we create a new qty by adding the cart item qty + the input qty
            $new_qty = (int)$item['qty'] + $qty;

           //if the new quantity is greater than the current stock quantity in the database
            if ($new_qty > $stock_quantity) {
                //the new qty becomes the new stock quantity
                $new_qty = $stock_quantity; 
            }

           //we update our item qty in the session with the new qty
            $item['qty'] = $new_qty;

           //item price is mutiplied with the new stock and product price 
            $item['total'] = (float)$item['price'] * $new_qty;

           //we change the booleon value to true and break
            $item_exists = true;

            break;
        }
    }
    
    unset($item);

    //if product does not exist
    if (!$item_exists) {
        //update the cart in the session
        $cart[] = [
            
            'product_id'    => $product['product_id'],
            'product_name'  => $product['product_name'],
            'category_name' => $product['category_name'],
            'qty'           => $qty,
            'price'         => (float)$product['price'],
            'total'         => (float)$product['price'] * $qty,
        ];
    }

    
    $total = 0;
    foreach ($cart as $item) {
        $total += (float)$item['total'];
    }

    //set the new session cart 
    session()->set([
        
        'cart'  => $cart,
        
        'total' => $total,
    ]);

    
    $this->trace('addToCart', 'CART SAVED | items={n} total={total} added_qty={qty}', [
        'n'     => count($cart),
        'total' => $total,
        'qty'   => $qty,
    ]);

    return redirect()->back()->with('message', 'Product added to cart');
    }

    
    public function updateQuantity(){
$this->trace('updateQuantity', 'ENTER | adjust item quantity');
        
    //we check  the session of the user does the user have valid login session
        if (!session()->get('logged_in')) {
            //if user has no session or session is expired or invalid return the message
            return redirect()->to('/userlogin')->with('error', 'invalid session or session expired');
        }
     
    /*this calls the function PendingSale info which check if the sale id is present in the session 
        if not present we return an erro if found we query the sale to get the sale status
    */
    if ($this->hasPendingSale()) {
        return redirect()->to('/newsales')->with('error', 'Complete or cancel the pending payment before changing the cart.');
    }
    
    $product_id = $this->request->getPost('product_id');
    $delta      = $this->request->getPost('delta');
    
    $delta = (int)$delta;
    
    if(!$product_id){
        return redirect()->back()->with('error','product not specified');
    }
    
    $cart = session()->get('cart') ?? [];
    
    $product_model = new ProductModel();
    $product = $product_model->find($product_id);
    
    if(!$product){
        return redirect()->back()->with('error','product not found');
    }
    
    
    $stock_quantity = (int)$product['stock_quantity'];
    
    $found = false;
    
    foreach($cart as &$item){
        
        if($item['product_id'] == $product_id){
            $found = true;
            
            $new_qty = (int)$item['qty'] + $delta;
            
            if($new_qty < 1){
                $new_qty = 1; 
            }
            
            if($delta > 0 && $new_qty > $stock_quantity){
                $new_qty = $stock_quantity; 
            }
            
            $item['qty'] = $new_qty;
            
            $item['total'] = (float)$item['price'] * $new_qty;
            
            break;
        }
    }
    
    unset($item);
    
    if(!$found){
        $this->trace('updateQuantity', 'ITEM NOT FOUND | product_id={product_id}', ['product_id' => $product_id]);
        return redirect()->back()->with('error','Item not found in cart');
    }
    
    $total = 0;
    foreach($cart as $item){
        $total += (float)$item['total'];
    }
    
    session()->set([
        'cart'  => $cart,
        'total' => $total,
    ]);
    
    $this->trace('updateQuantity', 'CART UPDATED | items={n} total={total}', ['n' => count($cart), 'total' => $total]);
    return redirect()->back()->with('message','Cart updated');
}
    
    public function removeFromCart(){
    $this->trace('removeFromCart', 'ENTER | remove item');
    
    if(!session()->get('logged_in')){
        return redirect()->to('/userlogin')->with('error','invalid session or session expired');
    }
    if ($this->hasPendingSale()) {
        return redirect()->to('/newsales')->with('error', 'Complete or cancel the pending payment before changing the cart.');
    }
    
    $product_id = $this->request->getPost('product_id');
    if(!$product_id){
        return redirect()->back()->with('error','product not found');
    }
    
    $cart = session()->get('cart') ?? [];
    
    $found = false;
    
    foreach($cart as $index => $item){
        if($item['product_id'] == $product_id){
            
            unset($cart[$index]);
            $found = true;
            
            break;
        }
    }
    
    if(!$found){
        return redirect()->back()->with('error','product cart not found');
    }
    
    $cart = array_values($cart);
    
    $total = 0;
    foreach($cart as $item){
        $total += (float)$item['total'];
    }
    
    session()->set('cart',  $cart);
    session()->set('total', $total);
    
    $this->trace('removeFromCart', 'ITEM REMOVED | items={n} total={total}', ['n' => count($cart), 'total' => $total]);
    return redirect()->to('/newsales')->with('message','Item removed from cart');
    
}
    
    public function clearCart()
    {
    $this->trace('clearCart', 'ENTER | clear cart');


    
    $session =session();
    if(!session()->get('logged_in')){
        return redirect()->to('/userlogin')->with('error','invalid session or session expired');
    }
    if ($this->hasPendingSale()) {
        return redirect()->to('/newsales')->with('error', 'Complete or cancel the pending payment before clearing the cart.');
    }
   

    
    session()->remove('cart');

    
    session()->remove('total');

    $this->trace('clearCart', 'SESSION CLEARED | cart removed');
    return redirect()->to('/newsales')->with('message','Cart cleared.');

   

    
    }

    public function forceClearPending()
{
    $this->trace('forceClearPending', 'ENTER | manual stuck-session reset');

        //we remove the sale_id from session this clears the pending sale lock
        session()->remove('sale_id');
    
        //we remove the transaction_id from session this clears any payment transaction reference
        session()->remove('transaction_id');
    
        //we remove the cart from session this clears all items the user added
        session()->remove('cart');
    
        //we remove the total from session this resets the cart total to zero
        session()->remove('total');
    
        //we redirect back to new sales page with a success message telling user the stuck session is cleared
        return redirect()->to('/newsales')->with('message', 'Stuck cart and pending sale cleared.');
    }


    
    public function checkout()
    { 
    $this->trace('checkout', 'ENTER | start sale checkout');
    
        //we check if the user is logged in if not redirect to login page
        if(!session()->get('logged_in')){
            return redirect()->to('/userlogin')->with('error','invalid session or session expired');
        }

        //we get the user_id from session and convert to integer
        $userId = (int) session()->get('user_id');
    
        //if user_id is not valid we redirect to login page
        if ($userId <= 0) {
            return redirect()->to('/userlogin')->with('error', 'Your user session is invalid. Please log in again.');
        }

        //we check if there is already a pending sale for this cart
        if ($this->hasPendingSale()) {
        error_log('[CHECKOUT-DEBUG] blocked: hasPendingSale() = true. '
            . 'sale_id=' . var_export(session()->get('sale_id'), true)
            . ' total=' . var_export(session()->get('total'), true));
        return redirect()->to('/newsales')->with('error', 'A payment is already pending for this cart.');
    }
    
        //we get the cart from session
        $cart = session()->get('cart') ?? [];
    
        //if cart is empty we abort checkout
        if(empty($cart)){
            $this->trace('checkout', 'CART EMPTY | abort checkout');
            return redirect()->back()->with('error','selected cart is empty');
        }
    
        //we calculate the total from cart items
        $total = 0;
        foreach($cart as $item){
            $total += (float)$item['total'];
        }
        //we save the total in session
        session()->set('total', $total);
    
        //we call the product model to verify stock
        $product_model = new ProductModel();
    
        //we loop through each cart item and check if product exists and has enough stock
        foreach($cart as $item){
        
            $product = $product_model->find($item['product_id']);
        
            //if product not found we return error
            if(!$product){
                return redirect()->back()->with('error','product not found');
            }
        
            //if stock quantity is less than requested quantity we return error
            if((int)$product['stock_quantity'] < (int)$item['qty']){
                return redirect()->back()->with('error','insufficient stock');
            }
        
        }
    
        //we get the username from session
        $user=session()->get('username');
    
        //we start a database transaction
        $db = \Config\Database::connect();
        $db->transStart();
        try {
            //we call the sale model
            $sale_model = new SaleModel();
        
            //we prepare the sale data
            $sale_data = [
                'status'         => 'PENDING',
                'total_amount'   => $total,
                'sale_date'      => date('Y-m-d'),
                'handled_by_user'=> $user
            ];
        
            //we insert the sale into database
            $sale_id = $sale_model->insert($sale_data);
        
            //if sale insertion failed we rollback and return error
            if (!$sale_id) {
                $db->transRollback();
                return redirect()->back()->with('error', 'Could not create the sale.');
            }

            $this->trace('checkout', 'SALE INSERTED | sale_id={sale_id} total={total}', [
                'sale_id' => $sale_id,
                'total'   => $total,
            ]);
        
            //we update the sale_number to match the sale_id
            $sale_model->update($sale_id, ['sale_number' => $sale_id]);
        
            //we call the sale item model
            $sale_item_model = new SaleItemModel();

            $User=session()->get('username');
            log_message('debug','session username value:'.var_export($user,true));

            if(!$User){
                log_message('erro','session username not found redirecting back. ');
                return redirect()->back()->with('error','session in username not found');
            
            }
        
            //we loop through cart items and insert each as a sale item
            foreach($cart as $item){
                $sale_item_model->insert([
                    'sale_id'             => $sale_id,
                    'product_id'          => $item['product_id'],
                    'quantity'            => $item['qty'],
                    'unit_price'          => $item['price'],
                    'subtotal'            => $item['total'],
                    'Date'                => date('Y-m-d'),
                    'created_by_user' => $User
                ]);
            }
        } catch (\Throwable $e) {
            //if any error occurs we rollback the transaction
            $db->transRollback();
            session()->remove('sale_id');

      
        
            session()->remove('transaction_id');
            log_message('error', 'Checkout failed before payment modal: {message}', [
                'message' => $e->getMessage(),
            ]);
            return redirect()->to('/newsales')->with('error', 'Checkout could not be created. Please try again.');
        }
    
        //we complete the database transaction
        $db->transComplete();
    
        //if transaction failed we return error
        if($db->transStatus() === false){

            return redirect()->back()->with('error','checkout transaction failed');
        }

        log_message('debug', 'Checkout committed: sale_id={sale_id}, user_id={user_id}, item_count={item_count}', [
            'sale_id' => $sale_id,
            'user_id' => $user,
            'item_count' => count($cart),
        ]);

        //we set the pending-sale lock only after the sale and all items commit
        session()->set('sale_id', $sale_id);
        $this->trace('checkout', 'LOCK SET | sale_id={sale_id} -> awaiting payment confirm', ['sale_id' => $sale_id]);
  
        //we redirect to new sales page with success message and show payment modal
        return redirect()->to('/newsales')
            ->with('message','Sale created. Confirm the payment details.')
            ->with('show_payment_modal', true);
    }
    
    public function showPaymentPage()
    {
$this->trace('showPaymentPage', 'ENTER | payment page');
    
        //we get the session
        $session=session();
    
        //we check if the user is logged in if not redirect to login page
        if(!session()->get('logged_in')){
            return redirect()->to('/userlogin')->with('error','invalid session or session expired');
        }

        //we get the sale_id from the session
        $sale_id=session()->get('sale_id');

        //we get the total from the session
        $total=session()->get('total');

        //if sale_id is not in session we redirect with error
        if(!$sale_id){
            return redirect()->to('/newsale')->with('error','sale_id not found in session');
        }

        //if total is not in session we redirect with error
        if(!$total){
            return redirect()->to('/newsale')->with('error','total not found in session');
        }


        //we call the sale model
        $sale_model=new SaleModel();

        //we find the sale in database using the sale_id
        $check_sale_id=$sale_model->find($sale_id);
        if(!$check_sale_id){
            return redirect()->back()->with('error','sale id not found in the Database');
        }
    
        //we get the sale status from database
        $check_sale_id_status=$sale_model->getSaleStatus($sale_id);
    
        //we check if the sale status is PENDING if not we redirect with error
        if(($check_sale_id_status['status'] ?? '') !== 'PENDING'){
            return redirect()->back()->with('message','transaction status error');
        }
    
        //we get the username from session
        $user=session()->get('username');
    


        //we return the payment page view with all required data
        return view('/newsale',[
            'total'=>$total,
            'user'=>$user,
            'check_sale_id'=>$check_sale_id,
            'check_sale_status'=>$check_sale_id_status

        ]);

    

    
        }

    public function processPayment()
{
$this->trace('processPayment', 'ENTER | payment processing begins');
    // ── ENTRY ──────────────────────────────────────────────────────────────
        //we log the start of payment processing for debugging
        error_log('========== PROCESS PAYMENT STARTED ==========');
        error_log('[PAYMENT] REQUEST METHOD: ' . $this->request->getMethod());
        error_log('[PAYMENT] POST data: ' . var_export($this->request->getPost(), true));

        //we check if the user is logged in if not redirect to login page
        if (!session()->get('logged_in')) {
            error_log('[PAYMENT] EARLY EXIT: not logged in');
            return redirect()->to('/userlogin')->with('error', 'invalid session or session expired');
        }

        //we get the sale_id and total from the session
        $sale_id = session()->get('sale_id');
        $total   = session()->get('total');

        //we log the session values for debugging
        error_log('[PAYMENT] session sale_id=' . var_export($sale_id, true)
            . ' | total=' . var_export($total, true)
            . ' | cart count=' . count(session()->get('cart') ?? []));

        //we check if this gateway reference was already processed before failing on cleared session
        $gateway_reference = $this->request->getPost('gateway_reference');
        if ((!$total || !$sale_id) && !empty($gateway_reference)) {
            $payment_transaction_model = new PaymentTransaction();
            $existing_transaction = $payment_transaction_model->findByGatewayReference($gateway_reference);

            if ($existing_transaction) {
                $this->trace('processPayment', 'IDEMPOTENT REPLAY | gateway_ref={ref} sale_id={sale_id} status={status}', [
                    'ref'     => $gateway_reference,
                    'sale_id' => $existing_transaction['sale_id'],
                    'status'  => $existing_transaction['transaction_status'],
                ]);
                error_log('[PAYMENT] IDEMPOTENT REPLAY: gateway_reference=' . $gateway_reference
                    . ' already processed for sale_id=' . $existing_transaction['sale_id']
                    . ' with status=' . $existing_transaction['transaction_status']);

                if ($existing_transaction['transaction_status'] === 'SUCCESS') {
                    return redirect()->to('/newsales')
                        ->with('message', 'This payment was already paid (Sale #' . $existing_transaction['sale_id'] . '). No duplicate payment was made.');
                }

                return redirect()->to('/newsales')
                    ->with('message', 'This payment was already processed (' . $existing_transaction['transaction_status'] . '). No duplicate entry.');
            }
        }

        //we check if total is missing in session
        if (!$total) {
            error_log('[PAYMENT] EARLY EXIT: missing total in session');
            return redirect()->to('/newsales')->with('error', 'missing total');
        }else if(!$sale_id){
            //we check if sale_id is missing in session
            error_log('[PAYMENT] EARLY EXIT: missing sale_id in session');
            return redirect()->to('/newsales')->with('error', 'missing sale_id session');

        }

        //we call the sale model to get the current sale from database
        $sale_model = new SaleModel();
        $current_sale = $sale_model->find($sale_id);
        $current_status = $current_sale['status'] ?? null;
    
        //we log the payment session check for debugging
        log_message('debug', 'Payment session check: sale_id={sale_id}, status={status}, total={total}', [
            'sale_id' => $sale_id,
            'status' => $current_status ?? 'missing',
            'total' => $total,
        ]);

        //if sale doesn't exist in database we clear the session and redirect with error
        if (!$current_sale) {
        $this->clearPaymentSession(false);
            return redirect()->to('/newsales')->with('error', 'The sale no longer exists. Please start again.');
    }

        //if sale is already paid we clear the session and redirect with message
        if ($current_status === 'PAID') {
            $this->clearPaymentSession(true);
            return redirect()->to('/newsales')->with('message', 'This sale was already paid. A new sale is ready.');
        }

        //if sale status is not PENDING we clear the session and redirect
        if ($current_status !== 'PENDING') {
            $this->clearPaymentSession(false);
            return redirect()->to('/newsales')->with('message', 'This payment session is already closed. No duplicate entry.');
        }

        // ── INPUT ──────────────────────────────────────────────────────────────
        //we get the payment method, transaction status and gateway reference from the form input
        $payment_method     = $this->request->getPost('payment_method');
        $transaction_status = $this->request->getPost('transaction_status');
        $gateway_reference  = $this->request->getPost('gateway_reference');

        //we log the input values for debugging
        error_log('[PAYMENT] inputs → method=' . var_export($payment_method, true)
            . ' | status=' . var_export($transaction_status, true)
            . ' | gateway_ref=' . var_export($gateway_reference, true));

        //we define allowed payment methods and validate the input
        $allowed_methods = ['mobileMoney', 'card', 'cash', 'bank_transfer'];
        if (!in_array($payment_method, $allowed_methods)) {
            error_log('[PAYMENT] EARLY EXIT: invalid payment method');
            return redirect()->to('/newsales')->with('error', 'invalid payment method');
        }

        //we define allowed transaction statuses and validate the input
        $allowed_statuses = ['SUCCESS', 'FAILED', 'PENDING', 'CANCELLED'];
        if (!in_array($transaction_status, $allowed_statuses)) {
            error_log('[PAYMENT] EARLY EXIT: invalid transaction status');
            return redirect()->to('/newsales')->with('error', 'invalid transaction status');
        }

        //we check if gateway reference is provided it's required for payment processing
        if (empty($gateway_reference)) {
            error_log('[PAYMENT] EARLY EXIT: gateway_reference empty');
            return redirect()->back()->with('error', 'gateway reference was not provided');
        }

        //we use the user-selected transaction_status from the form
        $payment_transaction_model = new PaymentTransaction();

        //we prepare the transaction data to be saved
        $transaction_data = [
            'sale_id'            => $sale_id,
            'payment_method'     => $payment_method,
            'transaction_status' => $transaction_status,
            'gateway_reference'  => $gateway_reference,
            'amount_attempted'   => $total,
            'created_at'         => date('Y-m-d H:i:s'),
        ];

    
        try {
            //we call the createIdempotent function which creates a new transaction or returns existing one
            //this prevents duplicate transactions with the same gateway reference
            [$transaction_id, $is_new] = $payment_transaction_model->createIdempotent($transaction_data);
        
            //if transaction already exists (not new) we handle it based on its current status
            if (!$is_new) {
          
            
                error_log('[PAYMENT] IDEMPOTENT: gateway_reference already processed, transaction_id=' . $transaction_id);
            
                //we fetch the existing transaction from database
                $existing_transaction = $payment_transaction_model->find($transaction_id);

                //we check if the existing transaction belongs to a different sale
                if (!$existing_transaction || (int) $existing_transaction['sale_id'] !== (int) $sale_id) {
                    error_log('[PAYMENT] REJECTED: gateway_reference belongs to another sale. '
                        . 'current_sale=' . var_export($sale_id, true)
                        . ' existing_sale=' . var_export($existing_transaction['sale_id'] ?? null, true));

                    //if sale_id exists we mark it as cancelled
                    if ($sale_id) {
                        (new SaleModel())->updateStatus($sale_id, 'CANCELLED');
                    }

                    //we clear the session
                    session()->remove('sale_id');
                    
                    session()->remove('transaction_id');
                    
                    return redirect()->to('/newsales')
                        ->with('error', 'This gateway reference was already used for another sale. Please use a new reference.');
                }
            
                //we store the transaction_id in session for consistency
                session()->set('transaction_id', $transaction_id);
            
                //we dispatch to the appropriate handler based on the EXISTING transaction's actual status
                switch ($existing_transaction['transaction_status']) {

                    //
                    case 'SUCCESS':
                        error_log('[PAYMENT] IDEMPOTENT → calling payment_success()');
                        //
                        return $this->completePayment();
                    case 'FAILED':
                        error_log('[PAYMENT] IDEMPOTENT → calling payment_failed()');
                        return $this->failPayment();
                    case 'PENDING':
                        error_log('[PAYMENT] IDEMPOTENT → calling payment_pending()');
                        return $this->markPaymentPending();
                    case 'CANCELLED':
                    default:
                        error_log('[PAYMENT] IDEMPOTENT → calling payment_cancelled()');
                        return $this->cancelPayment();
                }
            }
        
            //we log that a new transaction was created
            error_log('[PAYMENT] NEW transaction created: ' . $transaction_id);
        
        } catch (\Throwable $e) {
                //if there's an error creating the transaction we log it and clear the session
                error_log('[PAYMENT] ERROR in idempotent create: ' . $e->getMessage());
                $this->clearPaymentSession(false);
                return redirect()->to('/newsales')->with('error', 'Payment processing error');
            }

            //we store the new transaction_id in session
            session()->set('transaction_id', $transaction_id);
            $this->trace('processPayment', 'DISPATCH | transaction_id={txn_id} status={status}', [
                'txn_id' => $transaction_id,
                'status' => $transaction_status,
            ]);
            error_log('[PAYMENT] transaction_id stored in session: ' . $transaction_id);
            error_log('[PAYMENT] switching on status: ' . $transaction_status);

            //we dispatch to the appropriate handler based on the transaction_status from the form
            switch ($transaction_status) {
                case 'SUCCESS':
                    error_log('[PAYMENT] → calling payment_success()');
                    return $this->completePayment();
                case 'FAILED':
                    error_log('[PAYMENT] → calling payment_failed()');
                    return $this->failPayment();
                case 'PENDING':
                    error_log('[PAYMENT] → calling payment_pending()');
                    return $this->markPaymentPending();
                case 'CANCELLED':
                default:
                    error_log('[PAYMENT] → calling payment_cancelled() (or default)');
                    return $this->cancelPayment();
            }
        }
    
    private function completePayment()
    {
$this->trace('completePayment', 'ENTER | payment success');
    
        //we check if the user is logged in if not redirect to login page
    if(!session()->get('logged_in')){
        return redirect()->to('/userlogin')->with('error','invalid session or session expired');
    }
    
        //we get the sale_id and transaction_id from the session
        $sale_id        = session()->get('sale_id');
        $transaction_id = session()->get('transaction_id');
    
        //we call the sale model to get the sale from database
        $sale_model = new SaleModel();
    
        //if no sale_id in session we redirect with error
        if(!$sale_id){
            return redirect()->to('/newsales')->with('error','no sale in session');
    }
    
        //we find the sale in database
        $sale = $sale_model->find($sale_id);
        if(!$sale){
            return redirect()->to('/newsales')->with('error','sale not found');
        }
    
        //if sale is already PAID we handle it idempotently - just show receipt and clear session
        if($sale['status'] === 'PAID'){
            $this->trace('completePayment', 'IDEMPOTENT | sale already PAID - showing receipt only | sale_id={sale_id}', ['sale_id' => $sale_id]);
            error_log('[PAYMENT-SUCCESS] IDEMPOTENT: Sale ' . $sale_id . ' already PAID, skipping processing');
        
            //we clear all session data related to this sale
            session()->remove('sale_id');
            session()->remove('cart');
            session()->remove('total');
            session()->remove('transaction_id');
     
            //we redirect to receipt page with success message
            return redirect()->to('/newsales/receipt/' . $sale_id)
                ->with('message', 'Payment already processed. Showing receipt.');
        }
    
        //we start a database transaction to ensure all operations succeed or fail together
        $db = \Config\Database::connect();
        $db->transStart();
    
        //we initialize the payment model and payment transaction model
        $payment_model            = new PaymentModel();
        $payment_transaction_model = new PaymentTransaction();
        $userId = session()->get('user_id');
    
        //we fetch the transaction from database using transaction_id
        $transaction = $transaction_id
            ? $payment_transaction_model->find($transaction_id)
            : null;

        //we validate the transaction - it must exist, belong to this sale, and have SUCCESS status
        if (!$transaction || $transaction['sale_id'] != $sale_id || $transaction['transaction_status'] !== 'SUCCESS') {
            $db->transRollback();
            error_log('[PAYMENT-SUCCESS] REJECTED: transaction is null, belongs to a '
                . 'different sale, or status is not SUCCESS. Rolling back.');
            $this->clearPaymentSession(false);
            return redirect()->to('/newsales')->with('error', 'A successful payment transaction is required.');
        }
    
        //we get the payment method from the transaction
        $payment_method  = $transaction['payment_method'];

        $this->trace('completePayment', 'TRANSACTION VALID | sale_id={sale_id} txn={txn_id} method={method} status=SUCCESS', [
            'sale_id' => $sale_id,
            'txn_id'  => $transaction_id,
            'method'  => $payment_method,
        ]);


        $payment_Status = $transaction['transaction_status'];

       log_message('debug', 'Fetched payment_status: ' . var_export($payment_Status, true));

    
        //we get the total from session
        $total = session()->get('total') ?? 0;
    
        //we insert the payment record into the database
        $payment_model->insert([
            'sale_id'          => $sale_id,
            'payment_method'   => $payment_method,
            'payment_status'       => $payment_Status,                  
            'amount'               => (int) round($total),
            'processed_by_user_id' => $userId,
            'payment_date'         => date('Y-m-d'),
        ]);
    
        //we update the sale status to PAID
        $sale_model->updateStatus($sale_id, 'PAID');
        $this->trace('completePayment', 'PAYMENT RECORDED + SALE MARKED PAID | sale_id={sale_id} method={method} status={status}', [
            'sale_id' => $sale_id,
            'method'  => $payment_method,
            'status'  => $payment_Status,
        ]);
    
        //we update the transaction status to SUCCESS
        if($transaction_id){
            $payment_transaction_model->update($transaction_id, ['transaction_status' => 'SUCCESS']);
        }
    
        //we get the sale items for this sale
        $sale_item_model = new SaleItemModel();
    
        $sale_items = $sale_item_model->getItemsBySale($sale_id);
    
        //if no sale items found we rollback and return error
        if(empty($sale_items)){
            $db->transRollback();
            $this->clearPaymentSession(false);
            return redirect()->back()->with('error', 'No sale items found for this sale.');
        }
    
        //we call the product model to decrement stock for each item
        $product_model = new ProductModel();
        foreach($sale_items as $item){
            $quantity = (int) $item['quantity'];
        
            //we decrement the stock quantity for this product
            $updated = $product_model->decrementStock($item['product_id'], $quantity);
            $this->trace('completePayment', 'STOCK DECREMENTED | product={product_id} qty={qty}', [
                'product_id' => $item['product_id'],
                'qty'        => $quantity,
            ]);

            //if stock decrement fails we rollback and return error
            if(!$updated){
                $db->transRollback();
                $this->clearPaymentSession(false);
                return redirect()->back()->with('error', 'Insufficient stock for product '.$item['product_id']);
            }
        }
    
        //we complete the database transaction
        $db->transComplete();
    
        //if transaction failed we clear session and return error
        if($db->transStatus() === false){
        
            $this->clearPaymentSession(false);
            return redirect()->back()->with('error', 'payment transaction failed');
        }
   
        //we clear all session data after successful payment
        session()->remove('cart');
        session()->remove('total');
        session()->remove('sale_id');
        session()->remove('transaction_id');
    
        $this->trace('completePayment', 'EXIT -> receipt | sale_id={sale_id} session cleared', ['sale_id' => $sale_id]);
        //we redirect to receipt page with success message
        return redirect()->to('/newsales/receipt/'.$sale_id)->with('message','payment success');
    
    }
    
    private function failPayment()
{
    $this->trace('failPayment', 'ENTER | payment failed');
    error_log('[PAYMENT-FAILED] entered');

        //we check if the user is logged in if not redirect to login page
        if (!session()->get('logged_in')) {
            return redirect()->to('/userlogin')->with('error', 'invalid session or session expired');
        }

        //we get the sale_id from the session
        $sale_id = session()->get('sale_id');

        //if sale_id exists we mark the sale and transaction as FAILED
        if ($sale_id) {
            $sale_model = new SaleModel();
            $payment_transaction_model = new PaymentTransaction();

            //we mark the transaction status as FAILED
            $payment_transaction_model->markStatusBySale($sale_id, 'FAILED');
            //we update the sale status to FAILED
            $sale_model->updateStatus($sale_id, 'FAILED');
            $this->trace('failPayment', 'SALE MARKED FAILED | sale_id={sale_id}', ['sale_id' => $sale_id]);
            error_log('[PAYMENT-FAILED] sale ' . $sale_id . ' marked FAILED');
        }

        //we remove the sale_id and transaction_id from session but keep the cart for retry
        session()->remove('sale_id');
        session()->remove('transaction_id');
   
        $this->trace('failPayment', 'EXIT -> newsales | lock released, cart kept for retry');
        //we redirect back to new sales page with error message
        return redirect()->to('/newsales')->with('error', 'payment failed. please try again');
    }
    

    private function markPaymentPending()
{
    $this->trace('markPaymentPending', 'ENTER | payment pending');
    error_log('[PAYMENT-PENDING] entered');

        //we check if the user is logged in if not redirect to login page
        if (!session()->get('logged_in')) {
            return redirect()->to('/userlogin')->with('error', 'invalid session or session expired');
        }

        //we get the sale_id from the session
        $sale_id = session()->get('sale_id');

        //if sale_id exists we mark the sale and transaction as PENDING
        if ($sale_id) {
            $sale_model = new SaleModel();
            $payment_transaction_model = new PaymentTransaction();

            //we mark the transaction status as PENDING
            $payment_transaction_model->markStatusBySale($sale_id, 'PENDING');
            //we update the sale status to PENDING
            $sale_model->updateStatus($sale_id, 'PENDING');
            $this->trace('markPaymentPending', 'SALE + TXN MARKED PENDING | sale_id={sale_id}', ['sale_id' => $sale_id]);
        }


        $this->trace('markPaymentPending', 'EXIT -> newsales | lock (sale_id) kept for cron job');
        //we redirect back to new sales page with message that payment is pending
        return redirect()->to('/newsales')->with('message', 'payment is pending. waiting for confirmation');
    }


    

    public function cancelPayment()
    {
$this->trace('cancelPayment', 'ENTER | payment cancelled');
        //we check if the user is logged in if not redirect to login page
        if(!session()->get('logged_in')){
            return redirect()->to('/userlogin')->with('error','invalid session or session expired');
        }
    
        //we get the sale_id from the session
        $sale_id = session()->get('sale_id');

    
        //we call the sale model
        $sale_model = new SaleModel();

        //if no sale_id in session we redirect with error
        if(!$sale_id){
            return redirect()->to('/newsales')->with('error','no sale in session');
        }

        //we find the sale in database
        $sale = $sale_model->find($sale_id);
        if(!$sale){
            return redirect()->to('/newsales')->with('error','sale not found');
        }

    
        //we call the payment transaction model
        $payment_transaction_model = new PaymentTransaction();
    
        //we mark the transaction status as CANCELLED
        $payment_transaction_model->markStatusBySale($sale_id, 'CANCELLED');
        $this->trace('cancelPayment', 'SALE + TXN MARKED CANCELLED | sale_id={sale_id}', ['sale_id' => $sale_id]);

    
        //we update the sale status to CANCELLED
        $sale_model->updateStatus($sale_id, 'CANCELLED');

    
        //we clear all session data including cart, total, sale_id, and transaction_id
        session()->remove('cart');
        session()->remove('total');
        session()->remove('sale_id');
        session()->remove('transaction_id');

    
        $this->trace('cancelPayment', 'EXIT -> newsales | session cleared');
        //we redirect back to new sales page with message that payment was cancelled
        return redirect()->to('/newsales')->with('message','payment cancelled');
        }


    
    public function showReceipt($sale_id)
    {
        //we check if the user is logged in if not redirect to login page
        if(!session()->get('logged_in')){
            return redirect()->to('/userlogin')->with('error','invalid session or session expired');
        }
    
        //we call the sale model to get sale details
        $sale_model = new SaleModel();
        $this->trace('showReceipt', 'ENTER | sale_id={sale_id}', ['sale_id' => $sale_id]);
    
        //we convert the sale_id to integer for safety
        $sale_id = (int)$sale_id;

    
        //we find the sale in database using the sale_id
        $sale = $sale_model->find($sale_id);

    
        //if sale not found we redirect with error
        if(!$sale){
            return redirect()->to('/newsales')->with('error','sale not found');
        }

    
        //we call the sale item model to get items for this sale
        $sale_item_model = new SaleItemModel();

    
        //we get all sale items for this sale
        $sale_items = $sale_item_model->getItemsBySale($sale_id);

        //if no sale items found we redirect with error
        if(empty($sale_items)){
            return redirect()->to('/newsales')->with('error','no sale items found for this sale');
        }

    
        //we call the product model to get product details for each item
        $product_model = new ProductModel();
        $products = [];
    
        //we loop through each sale item and build product info array
        foreach($sale_items as $item){
            $product = $product_model->find($item['product_id']);
            $products[] = [
                'product_name' => $product['product_name'] ?? 'Unknown',
                'price'        => $item['unit_price'],   
                'qty'          => $item['quantity'],     
                'total'        => $item['subtotal'],     
            ];
        }

    
        //we call the payment model to get payment details for this sale
        $payment_model = new PaymentModel();
    
        //we get the payment record for this sale
        $payment = $payment_model->getPaymentBySale($sale_id);
    
        //we get the payment method defaulting to cash if not found
        $payment_method = $payment['payment_method'] ?? 'cash';

    
        //we get the username from session defaulting to Unknown if not found
        $user = session()->get('username') ?: 'Unknown';

    
        //we get the total amount from the sale
        $total_amount = (float)$sale['total_amount'];

        //we prepare the receipt data array
        $receipt_data = [
            'sale_id'          => $sale_id,
            'receipt_number'   => $sale_id,
            'generated_at'     => date('Y-m-d'),
            'handeled_by_user' => $user,
            'total_amount'     => $total_amount,
        ];

    
        //we call the receipt model
        $receipt_model = new ReceiptModel();
    
        //we check if a receipt already exists for this sale
        $existing_receipt = $receipt_model->getBySale($sale_id);
        if($existing_receipt){
            //if receipt exists we use the existing receipt number and generated date
            $receipt_data['receipt_number'] = $existing_receipt['receipt_number'];
            $receipt_data['generated_at'] = $existing_receipt['generated_at'];
        } else {
            //if no receipt exists we insert a new one
            $receipt_model->insert($receipt_data);
        }

    
        //we prepare all data to send to the view
        $data = [
            'sale'           => $sale,
            'sale_items'     => $sale_items,
            'products'       => $products,
            'payment_method' => $payment_method,
            'cashier'        => $user,
            'total_amount'   => $total_amount,
            'receipt_number' => $receipt_data['receipt_number'],
            'generated_at'   => $receipt_data['generated_at'],
        ];

    
  

        $this->trace('showReceipt', 'EXIT -> render receipt | sale_id={sale_id} total={total}', [
            'sale_id' => $sale_id,
            'total'   => $total_amount,
        ]);
        //we render the receipt view with all the data
        return view('Dashboard/test2.html', $data);
        }

    public function listReceipts()
    {
            //we check if the user is logged in if not redirect to login page
            if(!session()->get('logged_in')){
                return redirect()->to('/userlogin')->with('error','invalid session or session expired');
            }

            //we call the receipt model to get all receipts from the database
            $receipt_model = new ReceiptModel();
        
            //we get all receipts stored in the database
            $receipts = $receipt_model->getAllReceipts();

            //we call the sale model to get sale details for each receipt
            $sale_model = new SaleModel();
        
            //we loop through each receipt and attach the sale date from the sale table
            foreach($receipts as &$r){
                $sale = $sale_model->find($r['sale_id'] ?? 0);
                $r['sale_date'] = $sale['sale_date'] ?? $r['generated_at'];
      
      
      
                }
            unset($r);

            //we prepare the data to send to the view with username and receipts list
            $data = [
                'user'     => session()->get('username'),
                'receipts' => $receipts,
            ];

            //we redirect to the receipts page (this might need to be a view instead of redirect)
            return redirect()->to(base_url('receipts'));
        }

    private function pendingSaleInfo(): array
    {
            //we get the sale_id from the session this tells us if there is a pending sale
            $saleId = session()->get('sale_id');
        
            //if no sale_id in session we return false for pending and null for sale_id
            if (!$saleId) {
                return ['pending' => false, 'sale_id' => null];
            }

            //we call the sale model to get the current status of this sale from the database
            $sale = (new SaleModel())->getSaleStatus($saleId);

            //we return an array with pending status (true if sale exists and status is PENDING) and the sale_id
            return [
                'pending' => ($sale !== null && $sale['status'] === 'PENDING'),
                'sale_id' => (int) $saleId,
            ];
        }

    private function hasPendingSale(): bool
    {
            //we get the sale_id from the session
            $saleId = session()->get('sale_id');
        
            //if no sale_id in session we return false because there is no pending sale
            if (!$saleId) {
                return false;
            }

            //we call the sale model to get the current status of this sale from the database
            $sale = (new SaleModel())->getSaleStatus($saleId);

            //we log the sale_id and status for debugging purposes
            error_log('[HASPENDINGSALE] sale_id=' . var_export($saleId, true)
                . ' | status=' . var_export($sale['status'] ?? null, true)
                . ' | returns PENDING=' . (($sale !== null && $sale['status'] === 'PENDING') ? 'YES' : 'no'));
        
            //we return true only if the sale exists and its status is PENDING
            return $sale !== null && $sale['status'] === 'PENDING';
        }

    private function clearPaymentSession(bool $clearCart): void
    {
            //we remove the sale_id from session this clears the pending sale reference
            session()->remove('sale_id');
        
            //we remove the transaction_id from session this clears the payment transaction reference
            session()->remove('transaction_id');
        
            //we remove the total from session this clears the cart total
            session()->remove('total');

            //if clearCart is true we also remove the cart from session
            //this is used when payment succeeds and we want to start fresh
            if ($clearCart) {
                session()->remove('cart');
            }

            //we log the session clearing action for debugging
            log_message('debug', 'Payment session cleared: clear_cart={clear_cart}', [
                'clear_cart' => $clearCart ? 'yes' : 'no',
            ]);
        }

}
