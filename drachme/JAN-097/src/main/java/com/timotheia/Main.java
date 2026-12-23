package com.timotheia;

import java.util.LinkedHashMap;
import java.util.Map;

/**
 * Command-line smoke entry point. Read and plan only: nothing here signs,
 * sends, or moves funds.
 *
 *   java com.timotheia.Main info
 *   java com.timotheia.Main templates
 *   java com.timotheia.Main read &lt;agreementId&gt; [chain]
 *   java com.timotheia.Main plan &lt;plain words...&gt;
 *   java com.timotheia.Main preview &lt;to&gt; &lt;calldataHex&gt; [chain]
 *   java com.timotheia.Main plan-template &lt;template&gt; &lt;payer&gt; &lt;payee&gt; &lt;amount&gt; [chain]
 */
public final class Main {

    private Main() {
    }

    public static void main(String[] args) {
        if (args.length == 0) {
            System.err.println("usage: info | templates | read <id> [chain] | plan <words...> | "
                    + "preview <to> <data> [chain] | plan-template <template> <payer> <payee> <amount> [chain]");
            System.exit(2);
        }
        String command = args[0];
        int needed = "read".equals(command) ? 2
                : "plan".equals(command) ? 2
                : "preview".equals(command) ? 3
                : "plan-template".equals(command) ? 5 : 1;
        if (args.length < needed) {
            System.err.println("missing arguments for: " + command);
            System.exit(2);
        }
        try {
            if ("info".equals(command)) {
                print(new TimotheiaClient().info());
            } else if ("templates".equals(command)) {
                System.out.println(Json.stringify(new TimotheiaClient().templates()));
            } else if ("read".equals(command)) {
                String chain = args.length > 2 ? args[2] : TimotheiaClient.DEFAULT_CHAIN;
                print(new TimotheiaClient(chain).readDeal(args[1]));
            } else if ("plan".equals(command)) {
                StringBuilder need = new StringBuilder();
                for (int i = 1; i < args.length; i++) {
                    if (i > 1) {
                        need.append(' ');
                    }
                    need.append(args[i]);
                }
                print(new TimotheiaClient().resolve(need.toString()));
            } else if ("preview".equals(command)) {
                String chain = args.length > 3 ? args[3] : TimotheiaClient.DEFAULT_CHAIN;
                print(new TimotheiaClient(chain).preview(args[1], args[2]));
            } else if ("plan-template".equals(command)) {
                String chain = args.length > 5 ? args[5] : TimotheiaClient.DEFAULT_CHAIN;
                Map<String, Object> params = new LinkedHashMap<String, Object>();
                params.put("chain", chain);
                params.put("payer", args[2]);
                params.put("payee", args[3]);
                params.put("amount", TimotheiaClient.validateWholeUnits(args[4]));
                print(new TimotheiaClient(chain).planTemplate(args[1], params));
            } else {
                System.err.println("unknown command: " + command);
                System.exit(2);
            }
        } catch (TimotheiaClient.ApiException e) {
            System.err.println("API error " + e.status + " " + e.code + ": " + e.getMessage()
                    + (e.retryable ? " (retryable)" : ""));
            System.exit(1);
        }
    }

    private static void print(Map<String, Object> value) {
        System.out.println(Json.stringify(value));
    }
}
