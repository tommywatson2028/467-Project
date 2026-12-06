Citation: AI-Generated Code
Tool: Copilot
Date: 11/02/2026
Prompt: can you add a drop down that allows the user to sort the items by price ascending and descending?
Code: This would be quite integrated into the system and I didn't know how to do that but once we had it set up we wouldn't have to touch it again. It was a quick fix that worked perfectly. 
URL: N/A, it is built into VSCode

Citation: AI-Generated Code
Tool: ChatGPT
Date: 11/20/2026
Prompt: how to make it post "The amount you have selected is more than the quantity in stock. The max amount has been applied to your cart." if this executes: else
            {
                $stmt = $pdo->prepare("
                UPDATE CART
                SET CartQty = ?
                WHERE TrackingID = ? AND Num = ?
                ");
                $stmt->execute([$stock, $trackingID, $_POST['update_id']]);
            }
Code: I didn't know how to do this part but I figured it would be pretty simple. Was easier to have AI code it for me rather than doing a lot of research for such a little part.
URL: https://chatgpt.com/

Citation: AI-Generated Code
Tool: Copilot
Date: 11/20/2026
Prompt: i have another table called INVENTORY that contains MariaDB [z1977897]> DESCRIBE INVENTORY;
+--------+---------+------+-----+---------+-------+
| Field | Type | Null | Key | Default | Extra |
+--------+---------+------+-----+---------+-------+
| Num | int(11) | NO | PRI | NULL | |
| InvQty | int(11) | NO | | NULL | |
+--------+---------+------+-----+---------+-------+ how do i change my prepare statment to include the inventory?
Code: I hadn't done this in a while so I couldn't remember how to do a JOIN with different tables. I could then follow this format for any other JOINs I had to do going forward. 
URL: N/A, it is built into VSCode

Citation: AI-Generated Code
Tool: Copilot
Date: 11/30/2026
Prompt: can i also add it so users can hide out of stock items. like a checkbox. also enter a minimum and maximum price. i will need a way to clear all these filters too
Code: Well... Turns out we had more filters to add. Copilot did it ezpz. 
URL: N/A, it is built into VSCode

Citation: AI-Generated Code
Tool: Copilot
Date: 11/30/2026
Prompt: please write code that shows how many items are in the cart. something to the left of the cart button in the top right that says in cart: #of items in cart. do not put it in i want to put it in myself. just give me the code
Code: I actually didn't like the second half of what it gave me so I wrote it myself but I used the prepare statement it gave me. The reason the prompt is written like that is because it was trying to put its code into my code itself and it was being weird.  
URL: N/A, it is built into VSCode
