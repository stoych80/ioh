# IOH

Bespoke registration and membership system synced with "OOMI" accounting system and GoCardless direct debit - Few steps bespoke registration with a number of custom fields, with option to choose at the end one off payment via PayPal or setup a direct debit (monthly, quarterly or annually) via GoCardless. The registration/profiles are synced with "OOMI" accounting system via its api i.e. changes in OOMi are reflected in the website and vice-versa handled via cronjob. The membership in the website is managed via OOMI and GoCardless for example if the user cancels their direct debit - the membership is cancelled in the website too. If the membership type price is changed in OOMI the website pulls this information and changes the GoCardless direct debit subscription amount accordingly.

OOMI -> Website -> GoCardless sync: 
wp-content/themes/ioh-avada-child-theme/custom_classes/OOMI.php