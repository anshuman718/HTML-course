var foodcost = prompt("Enter the total food cost: "); // or any default value of foodcost can be assigned here. This is a prompt dialog box. It is used to get input from the user. The value entered by the user is stored in the variable foodcost.
var no=prompt("Enter the number of people: ");  // The value entered by the user is stored in the variable no.
document.write("Food Cost: " + foodcost + "<br>");

document.write("Each one of you has to pay: " + (foodcost/no).toFixed(2) + "<br>");

// ToFixed() method is used to format a number to a specified number of decimal places. In this case, we are formatting the result of the division to 2 decimal places.

